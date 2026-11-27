<?php

use App\Http\Controllers\Api\WearableSyncController;
use App\Http\Middleware\AuthenticateApiToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Prefix /api ditambahkan otomatis oleh Laravel.
Route::middleware(['throttle:30,1', AuthenticateApiToken::class])->group(function () {
    // Dipanggil ponsel setelah scan untuk memastikan token diterima.
    Route::get('/wearable/ping', fn (Request $request) => response()->json(['message' => 'OK', 'name' => $request->user()->name]));

    Route::post('/wearable/sync', WearableSyncController::class);
});
