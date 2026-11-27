<?php

namespace App\Services;

use App\Models\DailyCheckin;
use App\Models\HealthProfile;
use App\Models\User;
use App\Models\WearableRecord;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Mesin skor berbasis aturan. Ini alat SKRINING gaya hidup, bukan alat diagnosis,
 * dan bobotnya belum divalidasi secara klinis.
 *
 * SKOR KEBUGARAN & PEMULIHAN HARIAN (0-100)
 *
 *   Komponen        Bobot  Rumus poin
 *   --------------  -----  ------------------------------------------------------
 *   Durasi tidur     30    min(jam_tidur / target_tidur, 1) x 30
 *   Kualitas tidur   15    (kualitas - 1) / 4 x 15
 *   Stres            20    (5 - stres) / 4 x 20
 *   Langkah          10    min(langkah / target_langkah, 1) x 10
 *   Air putih        10    min(gelas / 8, 1) x 10
 *   Kafein            5    0-2 gelas: 5 | 3: 3 | 4: 1.5 | >=5: 0
 *   Keluhan fisik    10    10 - 3 x jumlah keluhan (minimum 0)
 *
 *   Jika data langkah hari itu belum ada, komponen langkah DIKELUARKAN dan skor
 *   diskalakan: skor = poin / 90 x 100. Pengguna tanpa wearable tidak dihukum.
 *
 * ZONA MINGGUAN (rata-rata skor 7 hari kalender terakhir, dibulatkan)
 *   75-100 : Optimal
 *   50-74  : Waspada Kelelahan (Fatigue Warning)
 *   < 50   : Risiko Burnout Tinggi
 *
 * RED FLAG (kejadian dalam 3 hari terakhir, termasuk hari ini)
 *   A. Jantung berdebar DAN tidur < 4 jam pada hari yang sama.
 *   B. Stres 5/5 selama 3 hari kalender berturut-turut.
 */
class HealthScoringService
{
    public const WATER_TARGET = 8;
    private const SYMPTOM_PENALTY = 3;

    public function calculateDailyScore(
        DailyCheckin $checkin,
        HealthProfile $profile,
        ?WearableRecord $wearable = null
    ): int {
        $targetSleep = max((float) $profile->target_sleep_hours, 1);
        $targetSteps = max((int) $profile->target_steps, 1);

        $points = min($checkin->sleep_hours / $targetSleep, 1) * 30;
        $points += ($checkin->sleep_quality - 1) / 4 * 15;
        $points += (5 - $checkin->stress_level) / 4 * 20;
        $points += min($checkin->water_glasses / self::WATER_TARGET, 1) * 10;
        $points += $this->caffeinePoints($checkin->caffeine_cups);
        $points += max(10 - count($checkin->realSymptoms()) * self::SYMPTOM_PENALTY, 0);
        $maxPoints = 90;

        if ($wearable?->steps !== null) {
            $points += min($wearable->steps / $targetSteps, 1) * 10;
            $maxPoints = 100;
        }

        return (int) round(max(0, min(100, $points / $maxPoints * 100)));
    }

    private function caffeinePoints(int $cups): float
    {
        return match (true) {
            $cups <= 2 => 5,
            $cups === 3 => 3,
            $cups === 4 => 1.5,
            default => 0,
        };
    }

    /** Hitung ulang skor tersimpan. Tanpa $dates = seluruh riwayat (mis. target berubah). */
    public function recalculate(User $user, ?array $dates = null): void
    {
        $profile = $user->healthProfile()->first() ?? $user->healthProfile;
        $wearables = $user->wearableRecords()->get()
            ->keyBy(fn (WearableRecord $w) => $w->record_date->toDateString());

        $checkins = $user->dailyCheckins()->get();

        if ($dates !== null) {
            $checkins = $checkins->filter(
                fn (DailyCheckin $c) => in_array($c->checkin_date->toDateString(), $dates, true)
            );
        }

        foreach ($checkins as $checkin) {
            $checkin->recovery_score = $this->calculateDailyScore(
                $checkin,
                $profile,
                $wearables->get($checkin->checkin_date->toDateString())
            );
            $checkin->save();
        }
    }

    /** @return array{key:string,label:string,color:string,advice:string} */
    public function classify(?int $score): array
    {
        return match (true) {
            $score === null => [
                'key' => 'no_data', 'label' => 'Belum Ada Data', 'color' => 'slate',
                'advice' => 'Isi check-in harian untuk melihat zona risikomu.',
            ],
            $score >= 75 => [
                'key' => 'optimal', 'label' => 'Optimal', 'color' => 'emerald',
                'advice' => 'Pertahankan pola tidur dan aktivitasmu.',
            ],
            $score >= 50 => [
                'key' => 'fatigue', 'label' => 'Waspada Kelelahan', 'color' => 'amber',
                'advice' => 'Tambah waktu istirahat dan cicil beban tugas.',
            ],
            default => [
                'key' => 'burnout', 'label' => 'Risiko Burnout Tinggi', 'color' => 'rose',
                'advice' => 'Prioritaskan istirahat dan pertimbangkan berbicara dengan konselor atau klinik kampus.',
            ],
        };
    }

    /**
     * Data harian lengkap untuk N hari terakhir. Hari tanpa data tetap muncul
     * (nilai null) supaya sumbu waktu grafik tidak melompat.
     */
    public function dailySeries(User $user, int $days = 14): Collection
    {
        $end = Carbon::today();
        $start = $end->copy()->subDays($days - 1);
        $range = [$start->toDateString(), $end->toDateString()];

        $checkins = $user->dailyCheckins()
            ->whereBetween('checkin_date', $range)->get()
            ->keyBy(fn (DailyCheckin $c) => $c->checkin_date->toDateString());

        $wearables = $user->wearableRecords()
            ->whereBetween('record_date', $range)->get()
            ->keyBy(fn (WearableRecord $w) => $w->record_date->toDateString());

        return collect(range(0, $days - 1))->map(function (int $offset) use ($start, $checkins, $wearables) {
            $date = $start->copy()->addDays($offset);
            $key = $date->toDateString();
            $c = $checkins->get($key);
            $w = $wearables->get($key);

            return [
                'date' => $key,
                'label' => $date->format('d/m'),
                'score' => $c?->recovery_score,
                'sleep_hours' => $c?->sleep_hours,
                'sleep_quality' => $c?->sleep_quality,
                'stress' => $c?->stress_level,
                'caffeine' => $c?->caffeine_cups,
                'water' => $c?->water_glasses,
                'symptoms' => $c ? $c->symptomLabels() : [],
                'notes' => $c?->notes,
                'steps' => $w?->steps,
                'heart_rate' => $w?->avg_heart_rate,
                'spo2' => $w?->spo2,
                'wearable_sleep_hours' => $w?->sleep_minutes !== null ? round($w->sleep_minutes / 60, 1) : null,
            ];
        });
    }

    /** Ringkasan dari hasil dailySeries(). */
    public function summarize(Collection $series): array
    {
        $avg = function (string $key, int $precision = 1) use ($series): ?float {
            $values = $series->pluck($key)->filter(fn ($v) => $v !== null);

            return $values->isEmpty() ? null : round($values->avg(), $precision);
        };

        $score = $avg('score', 0);
        $score = $score === null ? null : (int) $score;
        $steps = $avg('steps', 0);
        $hr = $avg('heart_rate', 0);

        return [
            'days' => $series->count(),
            'checkin_count' => $series->whereNotNull('score')->count(),
            'avg_score' => $score,
            'avg_sleep' => $avg('sleep_hours'),
            'avg_stress' => $avg('stress'),
            'avg_caffeine' => $avg('caffeine'),
            'avg_water' => $avg('water'),
            'avg_steps' => $steps === null ? null : (int) $steps,
            'avg_heart_rate' => $hr === null ? null : (int) $hr,
            'steps_trend' => $this->stepsTrend($series),
            'top_symptoms' => $series->pluck('symptoms')->flatten()->countBy()->sortDesc()->all(),
            'zone' => $this->classify($score),
        ];
    }

    /** Bandingkan 3 hari terakhir dengan hari-hari sebelumnya (ambang +/-10%). */
    private function stepsTrend(Collection $series): string
    {
        $recent = $series->slice(-3)->pluck('steps')->filter(fn ($v) => $v !== null);
        $before = $series->slice(0, -3)->pluck('steps')->filter(fn ($v) => $v !== null);

        if ($recent->isEmpty() || $before->isEmpty() || $before->avg() == 0) {
            return 'belum cukup data';
        }

        $change = ($recent->avg() - $before->avg()) / $before->avg();

        return match (true) {
            $change > 0.10 => 'naik',
            $change < -0.10 => 'turun',
            default => 'stabil',
        };
    }

    public function weeklySummary(User $user): array
    {
        return $this->summarize($this->dailySeries($user, 7));
    }

    /** @return array<int, array{code:string,title:string,message:string}> */
    public function detectRedFlags(User $user): array
    {
        $today = Carbon::today();
        $recentFrom = $today->copy()->subDays(2)->toDateString();

        // Ambil 5 hari agar rangkaian 3 hari yang berakhir 2 hari lalu tetap terbaca.
        $checkins = $user->dailyCheckins()
            ->whereBetween('checkin_date', [$today->copy()->subDays(4)->toDateString(), $today->toDateString()])
            ->orderBy('checkin_date')
            ->get();

        $flags = [];

        $palpitation = $checkins->contains(fn (DailyCheckin $c) => $c->checkin_date->toDateString() >= $recentFrom
            && $c->sleep_hours < 4
            && in_array('jantung_berdebar', $c->realSymptoms(), true));

        if ($palpitation) {
            $flags[] = [
                'code' => 'palpitation_sleep',
                'title' => 'Jantung berdebar dan tidur sangat kurang',
                'message' => 'Segera beristirahat, hentikan kafein, dan konsultasikan ke klinik kampus atau fasilitas kesehatan terdekat. Jika disertai nyeri dada, sesak napas, atau pingsan, hubungi 119 atau langsung ke IGD.',
            ];
        }

        $streak = 0;
        $previous = null;

        foreach ($checkins as $c) {
            if ($c->stress_level < 5) {
                $streak = 0;
            } elseif ($previous && $previous->copy()->addDay()->isSameDay($c->checkin_date)) {
                $streak++;
            } else {
                $streak = 1;
            }
            $previous = $c->checkin_date;

            if ($streak >= 3 && $c->checkin_date->toDateString() >= $recentFrom) {
                $flags[] = [
                    'code' => 'max_stress_streak',
                    'title' => 'Stres maksimal 3 hari berturut-turut',
                    'message' => 'Ambil jeda istirahat dan bicarakan bebanmu dengan konselor atau klinik kampus maupun fasilitas kesehatan terdekat.',
                ];
                break;
            }
        }

        return $flags;
    }
}
