<?php

namespace App\Http\Controllers;

use App\Services\HealthScoringService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    /** Laporan konsultasi 14 hari (print-friendly). */
    public function __invoke(Request $request, HealthScoringService $scoring): View
    {
        $user = $request->user();
        $series = $scoring->dailySeries($user, 14);

        return view('report-print', [
            'user' => $user,
            'profile' => $user->healthProfile,
            'series' => $series,
            'summary' => $scoring->summarize($series),
            'redFlags' => $scoring->detectRedFlags($user),
            'periodStart' => today()->subDays(13),
            'periodEnd' => today(),
            'generatedAt' => now(),
        ]);
    }
}
