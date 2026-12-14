<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Memverifikasi token Cloudflare Turnstile ke endpoint siteverify. */
class TurnstileRule implements ValidationRule
{
    /** Turnstile aktif hanya bila site key diisi. */
    public static function enabled(): bool
    {
        return filled(config('services.turnstile.site_key'));
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '' || strlen($value) > 2048) {
            $fail('Verifikasi keamanan gagal. Muat ulang halaman lalu coba lagi.');

            return;
        }

        $secret = config('services.turnstile.secret_key');

        if (blank($secret)) {
            Log::error('TURNSTILE_SITE_KEY terisi tetapi TURNSTILE_SECRET_KEY kosong.');
            $fail('Verifikasi keamanan belum dikonfigurasi dengan benar.');

            return;
        }

        try {
            $response = Http::asForm()
                ->timeout(8)
                ->post(config('services.turnstile.verify_url'), [
                    'secret' => $secret,
                    'response' => $value,
                    'remoteip' => request()->ip(),
                ]);

            $ok = $response->successful() && $response->json('success') === true;
        } catch (Throwable $e) {
            Log::warning('Turnstile tidak terjangkau', ['reason' => mb_substr($e->getMessage(), 0, 200)]);
            $fail('Verifikasi keamanan tidak bisa dihubungi. Coba lagi sebentar.');

            return;
        }

        if (! $ok) {
            Log::info('Turnstile ditolak', ['codes' => $response->json('error-codes')]);
            $fail('Verifikasi keamanan gagal. Muat ulang halaman lalu coba lagi.');
        }
    }
}
