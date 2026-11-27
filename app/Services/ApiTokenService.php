<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

/**
 * Satu-satunya tempat aturan format token, dipakai saat MEMBUAT maupun MENGECEK:
 *  - api_token_hash      = SHA-256 dari token asli  (untuk mencocokkan Bearer token)
 *  - api_token_encrypted = token asli terenkripsi   (hanya untuk menampilkan QR)
 */
class ApiTokenService
{
    public function hash(string $plain): string
    {
        return hash('sha256', trim($plain));
    }

    public function findUser(string $plain): ?User
    {
        return trim($plain) === '' ? null : User::where('api_token_hash', $this->hash($plain))->first();
    }

    /**
     * Buat token bila belum ada. Mengembalikan null bila token lama ada tetapi
     * tidak bisa ditampilkan lagi (dibuat lewat artisan versi lama, atau APP_KEY berubah);
     * token itu tidak diganti diam-diam agar perangkat yang memakainya tidak terputus.
     */
    public function ensure(User $user): ?string
    {
        return $user->api_token_hash ? $this->reveal($user) : $this->regenerate($user);
    }

    public function regenerate(User $user): string
    {
        $plain = Str::random(48);

        $user->forceFill([
            'api_token_hash' => $this->hash($plain),
            'api_token_encrypted' => Crypt::encryptString($plain),
        ])->save();

        return $plain;
    }

    private function reveal(User $user): ?string
    {
        if (! $user->api_token_encrypted) {
            return null;
        }

        try {
            $plain = Crypt::decryptString($user->api_token_encrypted);
        } catch (DecryptException) {
            return null;
        }

        return hash_equals($user->api_token_hash, $this->hash($plain)) ? $plain : null;
    }
}
