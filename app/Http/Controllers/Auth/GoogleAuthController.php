<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        if (blank(config('services.google.client_id'))) {
            return redirect()->route('login')->withErrors(['email' => 'Login dengan Google belum diaktifkan.']);
        }

        return $this->driver()->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        if ($request->filled('error')) {
            return $this->failed('Login dengan Google dibatalkan.');
        }

        try {
            $google = $this->driver()->user();
        } catch (Throwable $e) {
            // Termasuk state tidak cocok (sesi kedaluwarsa) dan kode otorisasi ditolak.
            Log::warning('Login Google gagal', ['reason' => mb_substr($e->getMessage(), 0, 200)]);

            return $this->failed('Login dengan Google gagal. Silakan coba lagi.');
        }

        $email = Str::lower(trim((string) $google->getEmail()));
        $googleId = (string) $google->getId();
        $verified = filter_var($google->user['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);

        // Email yang belum diverifikasi Google tidak boleh dipakai untuk menautkan akun.
        if ($email === '' || $googleId === '' || ! $verified) {
            return $this->failed('Email akun Google belum terverifikasi.');
        }

        $isNew = false;

        $user = DB::transaction(function () use ($email, $googleId, $google, &$isNew) {
            $user = User::where('google_id', $googleId)->first()
                ?? User::where('email', $email)->first();

            if ($user) {
                if ($user->google_id !== null && $user->google_id !== $googleId) {
                    return null; // email ini sudah ditautkan ke akun Google lain
                }

                if ($user->google_id === null) {
                    $user->google_id = $googleId;
                }
                $user->email_verified_at ??= now();
                $user->save();

                return $user;
            }

            $user = new User([
                'name' => Str::limit(trim((string) $google->getName()) ?: Str::before($email, '@'), 100, ''),
                'email' => $email,
            ]);
            $user->google_id = $googleId;
            $user->email_verified_at = now();
            $user->save();
            $user->healthProfile()->create([]);
            $isNew = true;

            return $user;
        });

        if (! $user) {
            return $this->failed('Email ini sudah ditautkan ke akun Google lain.');
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        return $isNew
            ? redirect()->route('profile.edit')->with('success', 'Akun dibuat lewat Google. Lengkapi profil kesehatanmu.')
            : redirect()->intended(route('dashboard'));
    }

    private function driver()
    {
        return Socialite::driver('google')
            ->redirectUrl(config('services.google.redirect') ?: route('google.callback'));
    }

    private function failed(string $message): RedirectResponse
    {
        return redirect()->route('login')->withErrors(['email' => $message]);
    }
}
