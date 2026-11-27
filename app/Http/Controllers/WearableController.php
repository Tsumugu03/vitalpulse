<?php

namespace App\Http\Controllers;

use App\Http\Requests\ImportWearableRequest;
use App\Http\Requests\ManualWearableRequest;
use App\Services\ApiTokenService;
use App\Services\HealthScoringService;
use App\Services\WearableCsvImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WearableController extends Controller
{
    public function index(Request $request, ApiTokenService $tokens): Response
    {
        $user = $request->user();
        $url = $this->mobileUrl($request);
        $token = $tokens->ensure($user);

        // no-store: halaman ini memuat token, jangan disimpan di cache.
        return response()->view('import-wearable', [
            'records' => $user->wearableRecords()->latest('record_date')->limit(14)->get(),
            'serverUrl' => $url,
            'pairing' => $url && $token ? ['url' => $url, 'token' => $token] : null,
        ])->header('Cache-Control', 'no-store, private');
    }

    /**
     * Alamat yang bisa dijangkau ponsel, berurutan: VITALPULSE_MOBILE_URL,
     * alamat yang sedang dibuka browser, lalu APP_URL. "localhost" ditolak
     * karena di ponsel artinya ponsel itu sendiri.
     */
    private function mobileUrl(Request $request): ?string
    {
        $candidates = [config('vitalpulse.mobile_url'), $request->root(), config('app.url')];

        foreach ($candidates as $url) {
            $host = $url ? parse_url($url, PHP_URL_HOST) : null;

            if ($host && ! in_array($host, ['localhost', '127.0.0.1', '0.0.0.0', '[::1]'], true)) {
                return rtrim($url, '/');
            }
        }

        return null;
    }

    public function template(WearableCsvImportService $importer): StreamedResponse
    {
        return response()->streamDownload(
            fn () => print($importer->templateCsv()),
            'template-wearable-vitalpulse.csv',
            ['Content-Type' => 'text/csv; charset=UTF-8']
        );
    }

    public function import(ImportWearableRequest $request, WearableCsvImportService $importer): RedirectResponse
    {
        try {
            $result = $importer->import($request->user(), $request->file('csv_file')->getRealPath());
        } catch (RuntimeException $e) {
            // QueryException juga turunan RuntimeException: jangan tampilkan detail SQL.
            if ($e instanceof \PDOException) {
                report($e);

                return back()->withErrors(['csv_file' => 'Data gagal disimpan. Coba lagi.']);
            }

            return back()->withErrors(['csv_file' => $e->getMessage()]);
        }

        return redirect()->route('wearable.index')
            ->with('success', "Impor selesai: {$result['inserted']} data baru, {$result['updated']} diperbarui, {$result['matched_checkins']} cocok dengan check-in, {$result['skipped']} baris dilewati.")
            ->with('importErrors', $result['errors']);
    }

    public function storeManual(ManualWearableRequest $request, HealthScoringService $scoring): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();
        $date = $data['record_date'];

        $record = $user->wearableRecords()->whereDate('record_date', $date)->first()
            ?? $user->wearableRecords()->make(['record_date' => $date]);

        // Kolom yang dikosongkan tidak menimpa data lama.
        $record->fill(array_filter($data, fn ($v) => $v !== null));
        $record->source = 'manual';
        $record->save();

        $scoring->recalculate($user, [$date]);

        return redirect()->route('wearable.index')->with('success', 'Data aktivitas disimpan.');
    }
}
