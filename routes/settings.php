<?php

use App\Http\Controllers\Settings\NotificationPreferencesController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function() {
    Route::redirect('settings', '/settings/profile');

    Route::get('settings/profile', fn () => view('app'))->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
});

Route::middleware(['auth', 'verified'])->group(function() {
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('settings/security', fn () => view('app'))->name('security.edit');

    Route::put('settings/password', [SecurityController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::get('settings/appearance', fn () => view('app'))->name('appearance.edit');
});

Route::get('settings/notifications', fn () => view('app'))->name('notification-preferences.edit');

// Called by the SPA with its Sanctum bearer token.
Route::middleware(['auth:sanctum'])->group(function() {
    Route::get('settings/notifications/preferences', [NotificationPreferencesController::class, 'show'])
        ->name('notification-preferences.show');
    Route::put('settings/notifications', [NotificationPreferencesController::class, 'update'])
        ->name('notification-preferences.update');
});
