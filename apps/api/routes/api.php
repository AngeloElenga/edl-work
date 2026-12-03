<?php

use App\Http\Controllers\Api\V1\Auth\LoginController;
use App\Http\Controllers\Api\V1\Auth\OtpController;
use App\Http\Controllers\Api\V1\Auth\PasswordResetController;
use App\Http\Controllers\Api\V1\Auth\RegisterController;
use App\Http\Controllers\Api\V1\Auth\SessionController;
use App\Http\Controllers\Api\V1\Auth\VerificationController;
use App\Http\Controllers\Api\V1\GeoController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\MeController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API EDL — version 1
|--------------------------------------------------------------------------
| Toutes les routes sont préfixées par /api/v1.
| Laravel est la seule autorité sur les permissions : chaque route privée
| passe par auth:sanctum + active, puis par une policy ou une permission.
*/

Route::prefix('v1')->name('v1.')->group(function () {

    // Public
    Route::get('health', HealthController::class)->name('health');

    Route::prefix('geo')->name('geo.')->group(function () {
        Route::get('communes', [GeoController::class, 'communes'])->name('communes');
        Route::get('communes/{commune}/quartiers', [GeoController::class, 'quartiers'])->name('quartiers');
    });

    // Authentification (module A)
    Route::prefix('auth')->name('auth.')->group(function () {
        Route::middleware('throttle:auth-send')->group(function () {
            Route::post('register', RegisterController::class)->name('register');
            Route::post('otp/resend', [OtpController::class, 'resend'])->name('otp.resend');
            Route::post('login', [LoginController::class, 'password'])->name('login');
            Route::post('login/otp', [LoginController::class, 'requestOtp'])->name('login.otp');
            Route::post('password/forgot', [PasswordResetController::class, 'forgot'])->name('password.forgot');
        });

        Route::middleware('throttle:auth-verify')->group(function () {
            Route::post('verify', VerificationController::class)->name('verify');
            Route::post('login/otp/verify', [LoginController::class, 'verifyOtp'])->name('login.otp.verify');
            Route::post('password/reset', [PasswordResetController::class, 'reset'])->name('password.reset');
        });

        Route::middleware(['auth:sanctum', 'active'])->group(function () {
            Route::post('logout', [LoginController::class, 'logout'])->name('logout');
            Route::get('sessions', [SessionController::class, 'index'])->name('sessions.index');
            Route::delete('sessions', [SessionController::class, 'destroyOthers'])->name('sessions.destroy-others');
            Route::delete('sessions/{session}', [SessionController::class, 'destroy'])->whereNumber('session')->name('sessions.destroy');
            Route::get('login-history', [SessionController::class, 'history'])->name('login-history');
        });
    });

    // Authentifié
    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::get('me', MeController::class)->name('me');
    });
});
