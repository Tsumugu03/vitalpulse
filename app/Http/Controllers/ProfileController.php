<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileRequest;
use App\Services\HealthScoringService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile', [
            'user' => $request->user(),
            'profile' => $request->user()->healthProfile,
        ]);
    }

    public function update(ProfileRequest $request, HealthScoringService $scoring): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();

        $user->update(['name' => $data['name']]);
        $user->healthProfile()->updateOrCreate([], collect($data)->except('name')->all());

        // Target berubah -> skor lama ikut disesuaikan.
        $scoring->recalculate($user);

        return redirect()->route('profile.edit')->with('success', 'Profil disimpan.');
    }
}
