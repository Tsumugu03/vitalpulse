<?php

namespace App\Http\Controllers;

use App\Services\HealthScoringService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, HealthScoringService $scoring): View
    {
        $user = $request->user();
        $series = $scoring->dailySeries($user, 14);

        return view('dashboard', [
            'user' => $user,
            'profile' => $user->healthProfile,
            'summary' => $scoring->summarize($series->slice(-7)->values()),
            'series' => $series,
            'redFlags' => $scoring->detectRedFlags($user),
            'todayCheckin' => $user->dailyCheckins()->whereDate('checkin_date', today())->first(),
            'chatMessages' => $user->chatMessages()->latest('id')->limit(20)->get()->reverse()->values(),
        ]);
    }
}
