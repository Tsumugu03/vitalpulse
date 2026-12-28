<?php

use App\Http\Controllers\AiAssistantController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\CheckinController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PairingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\WearableController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? redirect()->route('dashboard') : view('welcome'))->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])
        ->middleware('throttle:20,1')->name('google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])
        ->middleware('throttle:20,1')->name('google.callback');
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])
        ->middleware('throttle:6,1')->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/checkin', [CheckinController::class, 'create'])->name('checkin.create');
    Route::post('/checkin', [CheckinController::class, 'store'])->name('checkin.store');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::get('/wearable', [WearableController::class, 'index'])->name('wearable.index');
    Route::get('/wearable/template', [WearableController::class, 'template'])->name('wearable.template');
    Route::post('/wearable/import', [WearableController::class, 'import'])->name('wearable.import');
    Route::post('/wearable/manual', [WearableController::class, 'storeManual'])->name('wearable.manual');
    Route::post('/wearable/pairing', [PairingController::class, 'regenerate'])
        ->middleware('throttle:6,1')->name('pairing.regenerate');

    Route::get('/report', ReportController::class)->name('report');

    Route::post('/assistant', [AiAssistantController::class, 'send'])
        ->middleware('throttle:10,1')->name('assistant.send');
    Route::delete('/assistant', [AiAssistantController::class, 'clear'])->name('assistant.clear');
});
