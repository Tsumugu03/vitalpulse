<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Impor CSV wearable.
 *
 * Format utama : date, steps, sleep_minutes, avg_heart_rate, spo2
 * Format tambahan (pola umum file ekspor Zepp Life):
 *   ACTIVITY       : date, steps, ...
 *   SLEEP          : date, deepSleepTime, shallowSleepTime, ...  (menit)
 *   HEARTRATE_AUTO : date, time, heartRate  (dirata-rata per tanggal)
 *
 * Sel kosong TIDAK menimpa data lama, sehingga beberapa file bisa diimpor bergantian.
 */
class WearableCsvImportService
{
    public const TEMPLATE_HEADERS = ['date', 'steps', 'sleep_minutes', 'avg_heart_rate', 'spo2'];

    private const MAX_ROWS = 100000;
    private const MAX_ERRORS = 10;
    private const DATE_FORMATS = ['Y-m-d', 'Y/m/d', 'd/m/Y', 'd-m-Y'];

    public function __construct(private HealthScoringService $scoring)
    {
    }

    public function templateCsv(): string
    {
        $lines = [implode(',', self::TEMPLATE_HEADERS)];
        $samples = [[7200, 430, 74, 98], [5400, 360, 78, 97], [8100, 465, 71, 98]];

        foreach ($samples as $i => $values) {
            $date = Carbon::today()->subDays(count($samples) - 1 - $i)->toDateString();
            $lines[] = $date.','.implode(',', $values);
        }

        return implode("\r\n", $lines)."\r\n";
    }

    /**
     * @return array{inserted:int,updated:int,matched_checkins:int,skipped:int,errors:array<int,string>}
     *
     * @throws RuntimeException jika file atau header tidak bisa dipakai
     */
    public function import(User $user, string $path): array
    {
        $handle = @fopen($path, 'r');

        if ($handle === false) {
            throw new RuntimeException('File CSV tidak bisa dibaca.');
        }

        try {
            [$days, $skipped, $errors] = $this->parse($handle);
        } finally {
            fclose($handle);
        }

        if ($days === []) {
            throw new RuntimeException('Tidak ada baris valid di file CSV. '.implode(' ', array_slice($errors, 0, 3)));
        }

        $result = DB::transaction(function () use ($user, $days) {
            $inserted = $updated = 0;

            foreach ($days as $date => $values) {
                $record = $user->wearableRecords()->whereDate('record_date', $date)->first();
                $record ? $updated++ : $inserted++;
                $record ??= $user->wearableRecords()->make(['record_date' => $date]);

                $record->fill($values + ['source' => 'csv'])->save();
            }

            return ['inserted' => $inserted, 'updated' => $updated];
        });

        $dates = array_keys($days);
        $this->scoring->recalculate($user, $dates);

        $matched = $user->dailyCheckins()->get()
            ->filter(fn ($c) => in_array($c->checkin_date->toDateString(), $dates, true))
            ->count();

        return $result + ['matched_checkins' => $matched, 'skipped' => $skipped, 'errors' => $errors];
    }

    /** @return array{0:array<string,array>,1:int,2:array<int,string>} */
    private function parse($handle): array
    {
        $firstLine = fgets($handle);

        if ($firstLine === false) {
            throw new RuntimeException('File CSV kosong.');
        }

        $firstLine = preg_replace('/^\xEF\xBB\xBF/', '', $firstLine); // buang BOM
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        $headers = array_map(
            fn ($h) => strtolower(trim((string) $h)),
            str_getcsv(trim($firstLine), $delimiter, '"', '')
        );
        $col = array_flip($headers);

        $isHeartRateLog = isset($col['heartrate']);
        $isZeppSleep = isset($col['deepsleeptime'], $col['shallowsleeptime']);
        $known = array_intersect(array_slice(self::TEMPLATE_HEADERS, 1), $headers);

        if (! isset($col['date']) || ($known === [] && ! $isHeartRateLog && ! $isZeppSleep)) {
            throw new RuntimeException(
                'Header CSV tidak dikenali. Gunakan kolom: '.implode(', ', self::TEMPLATE_HEADERS).'.'
            );
        }

        $days = [];
        $heart = [];
        $errors = [];
        $skipped = 0;
        $line = 1;

        while (($row = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
            $line++;

            if ($line > self::MAX_ROWS) {
                throw new RuntimeException('File terlalu besar (maksimal '.self::MAX_ROWS.' baris).');
            }

            if ($row === [null] || trim(implode('', $row)) === '') {
                continue;
            }

            $get = fn (string $name) => isset($col[$name]) ? trim((string) ($row[$col[$name]] ?? '')) : '';

            try {
                $date = $this->parseDate($get('date'));

                if ($isHeartRateLog) {
                    $bpm = $this->number($get('heartrate'), 'heartRate', 0, 250);
                    if ($bpm !== null && $bpm >= 30) {
                        $heart[$date][] = $bpm;
                    }
                    continue;
                }

                // "7,200" atau "7.200" (pemisah ribuan) ditolak agar tidak terbaca 7 langkah.
                if ($get('steps') !== '' && strtolower($get('steps')) !== 'null'
                    && ! preg_match('/^\d+([.,]0{1,2})?$/', $get('steps'))) {
                    throw new RuntimeException('steps harus angka bulat tanpa pemisah ribuan.');
                }

                $values = [
                    'steps' => $this->number($get('steps'), 'steps', 0, 100000),
                    'sleep_minutes' => $this->number($get('sleep_minutes'), 'sleep_minutes', 0, 1440),
                    'avg_heart_rate' => $this->number($get('avg_heart_rate'), 'avg_heart_rate', 0, 250),
                    'spo2' => $this->number($get('spo2'), 'spo2', 0, 100),
                ];

                if ($isZeppSleep) {
                    $deep = $this->number($get('deepsleeptime'), 'deepSleepTime', 0, 1440) ?? 0;
                    $light = $this->number($get('shallowsleeptime'), 'shallowSleepTime', 0, 1440) ?? 0;
                    $values['sleep_minutes'] = min($deep + $light, 1440);
                }

                // Nilai 0 pada sensor ini berarti "tidak terekam".
                foreach (['sleep_minutes', 'avg_heart_rate', 'spo2'] as $key) {
                    if ($values[$key] !== null && $values[$key] <= 0) {
                        $values[$key] = null;
                    }
                }

                if ($values['avg_heart_rate'] !== null && $values['avg_heart_rate'] < 30) {
                    throw new RuntimeException('avg_heart_rate di luar rentang wajar.');
                }
                if ($values['spo2'] !== null && $values['spo2'] < 50) {
                    throw new RuntimeException('spo2 di luar rentang wajar.');
                }

                foreach (['steps', 'sleep_minutes', 'avg_heart_rate'] as $key) {
                    if ($values[$key] !== null) {
                        $values[$key] = (int) round($values[$key]);
                    }
                }

                $values = array_filter($values, fn ($v) => $v !== null);

                if ($values === []) {
                    throw new RuntimeException('tidak ada nilai yang bisa disimpan.');
                }

                $days[$date] = array_merge($days[$date] ?? [], $values);
            } catch (RuntimeException $e) {
                $skipped++;
                if (count($errors) < self::MAX_ERRORS) {
                    $errors[] = "Baris {$line}: {$e->getMessage()}";
                }
            }
        }

        foreach ($heart as $date => $samples) {
            $days[$date]['avg_heart_rate'] = (int) round(array_sum($samples) / count($samples));
        }

        ksort($days);

        return [$days, $skipped, $errors];
    }

    private function parseDate(string $value): string
    {
        $value = substr($value, 0, 10); // toleran terhadap "YYYY-MM-DD HH:MM:SS"

        foreach (self::DATE_FORMATS as $format) {
            $parsed = \DateTimeImmutable::createFromFormat('!'.$format, $value);

            // Cek bolak-balik agar tanggal seperti 31/02 ditolak, bukan digeser.
            if ($parsed && $parsed->format($format) === $value) {
                $date = $parsed->format('Y-m-d');

                if ($date > Carbon::today()->toDateString()) {
                    throw new RuntimeException("tanggal {$value} ada di masa depan.");
                }

                return $date;
            }
        }

        throw new RuntimeException('format tanggal tidak valid (pakai YYYY-MM-DD).');
    }

    private function number(string $value, string $field, float $min, float $max): ?float
    {
        if ($value === '' || strtolower($value) === 'null') {
            return null;
        }

        $value = str_replace(',', '.', $value);

        if (! is_numeric($value) || (float) $value < $min || (float) $value > $max) {
            throw new RuntimeException("{$field} tidak valid.");
        }

        return (float) $value;
    }
}
