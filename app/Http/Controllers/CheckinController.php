<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCheckinRequest;
use App\Services\HealthScoringService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class CheckinController extends Controller
{
    /** ?date=YYYY-MM-DD memuat data tanggal tersebut untuk diedit. */
    public function create(Request $request): View
    {
        $date = (string) $request->query('date', '');
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        if (! $parsed || $parsed->format('Y-m-d') !== $date || $date > today()->toDateString()) {
            $date = today()->toDateString();
        }

        return view('checkin', [
            'date' => $date,
            'checkin' => $request->user()->dailyCheckins()->whereDate('checkin_date', $date)->first(),
            'symptomOptions' => config('vitalpulse.symptoms'),
            'recent' => $request->user()->dailyCheckins()->latest('checkin_date')->limit(7)->get(),
        ]);
    }

    public function store(StoreCheckinRequest $request, HealthScoringService $scoring): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();
        $date = Carbon::parse($data['checkin_date'])->toDateString();

        // Satu check-in per tanggal: update bila sudah ada.
        $checkin = $user->dailyCheckins()->whereDate('checkin_date', $date)->first()
            ?? $user->dailyCheckins()->make();

        $checkin->fill($data);
        $checkin->recovery_score = $scoring->calculateDailyScore(
            $checkin,
            $user->healthProfile,
            $user->wearableRecords()->whereDate('record_date', $date)->first()
        );
        $checkin->save();

        return redirect()->route('dashboard')
            ->with('success', "Check-in tersimpan. Skor kebugaran: {$checkin->recovery_score}/100.");
    }
}
