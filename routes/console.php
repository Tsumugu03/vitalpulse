<?php

use App\Models\User;
use App\Services\ApiTokenService;
use Illuminate\Support\Facades\Artisan;

// Opsional: token juga dibuat otomatis di halaman Wearable.
Artisan::command('vitalpulse:token {email}', function (string $email, ApiTokenService $tokens) {
    $user = User::where('email', strtolower($email))->first();

    if (! $user) {
        $this->error('Pengguna tidak ditemukan.');

        return 1;
    }

    $this->info('API token baru (token lama tidak berlaku):');
    $this->line($tokens->regenerate($user));

    return 0;
})->purpose('Buat ulang API token untuk VitalPulse Sync');
