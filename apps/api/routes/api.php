<?php

use App\Http\Controllers\Api\V1\Admin\FeatureFlagController;
use App\Http\Controllers\Api\V1\Auth\LoginController;
use App\Http\Controllers\Api\V1\Auth\OtpController;
use App\Http\Controllers\Api\V1\Auth\PasswordResetController;
use App\Http\Controllers\Api\V1\Auth\RegisterController;
use App\Http\Controllers\Api\V1\Auth\SessionController;
use App\Http\Controllers\Api\V1\Auth\TwoFactorController;
use App\Http\Controllers\Api\V1\Auth\VerificationController;
use App\Http\Controllers\Api\V1\FeatureController;
use App\Http\Controllers\Api\V1\GeoController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\Me\AvatarController;
use App\Http\Controllers\Api\V1\Me\ConsentController;
use App\Http\Controllers\Api\V1\Me\ContactController;
use App\Http\Controllers\Api\V1\Me\EducationController;
use App\Http\Controllers\Api\V1\Me\ExperienceController;
use App\Http\Controllers\Api\V1\Me\ProfileController;
use App\Http\Controllers\Api\V1\Me\SkillController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\PublicProfileController;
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
    Route::get('features', FeatureController::class)->name('features');

    Route::prefix('geo')->name('geo.')->group(function () {
        Route::get('communes', [GeoController::class, 'communes'])->name('communes');
        Route::get('communes/{commune}/quartiers', [GeoController::class, 'quartiers'])->name('quartiers');
    });

    // Authentification (module A)
    Route::prefix('auth')->name('auth.')->group(function () {
        Route::middleware('throttle:auth-send')->group(function () {
            Route::post('register', RegisterController::class)->middleware('feature:registration')->name('register');
            Route::post('otp/resend', [OtpController::class, 'resend'])->name('otp.resend');
            Route::post('login', [LoginController::class, 'password'])->name('login');
            Route::post('login/otp', [LoginController::class, 'requestOtp'])->middleware('feature:login_sms_code')->name('login.otp');
            Route::post('password/forgot', [PasswordResetController::class, 'forgot'])->name('password.forgot');
        });

        Route::middleware('throttle:auth-verify')->group(function () {
            Route::post('verify', VerificationController::class)->name('verify');
            Route::post('login/otp/verify', [LoginController::class, 'verifyOtp'])->middleware('feature:login_sms_code')->name('login.otp.verify');
            Route::post('password/reset', [PasswordResetController::class, 'reset'])->name('password.reset');
            Route::post('mfa/challenge', [TwoFactorController::class, 'challenge'])->name('mfa.challenge');
        });

        Route::middleware(['auth:sanctum', 'active'])->group(function () {
            Route::post('logout', [LoginController::class, 'logout'])->name('logout');
            Route::get('sessions', [SessionController::class, 'index'])->name('sessions.index');
            Route::delete('sessions', [SessionController::class, 'destroyOthers'])->name('sessions.destroy-others');
            Route::delete('sessions/{session}', [SessionController::class, 'destroy'])->whereNumber('session')->name('sessions.destroy');
            Route::get('login-history', [SessionController::class, 'history'])->name('login-history');

            Route::get('mfa', [TwoFactorController::class, 'show'])->name('mfa.show');
            Route::post('mfa/setup', [TwoFactorController::class, 'setup'])->name('mfa.setup');
            Route::middleware('throttle:auth-verify')->group(function () {
                Route::post('mfa/confirm', [TwoFactorController::class, 'confirm'])->name('mfa.confirm');
                Route::post('mfa/recovery-codes', [TwoFactorController::class, 'regenerateRecoveryCodes'])->name('mfa.recovery-codes');
                Route::delete('mfa', [TwoFactorController::class, 'destroy'])->name('mfa.destroy');
            });
        });
    });

    // Profils publics et référentiel des compétences
    Route::get('profiles/{edlId}', PublicProfileController::class)->middleware('feature:public_profiles')->name('profiles.show');
    Route::get('skills', [SkillController::class, 'search'])->name('skills.search');

    // Authentifié : l'utilisateur et ses propres données
    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::get('me', MeController::class)->name('me');

        Route::prefix('me')->name('me.')->group(function () {
            Route::get('profile', [ProfileController::class, 'show'])->name('profile.show');
            Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
            Route::post('avatar', [AvatarController::class, 'store'])->middleware('feature:avatar_upload')->name('avatar.store');
            Route::delete('avatar', [AvatarController::class, 'destroy'])->name('avatar.destroy');

            Route::put('skills', [SkillController::class, 'sync'])->name('skills.sync');

            Route::get('experiences', [ExperienceController::class, 'index'])->name('experiences.index');
            Route::post('experiences', [ExperienceController::class, 'store'])->name('experiences.store');
            Route::put('experiences/{experience}', [ExperienceController::class, 'update'])->whereNumber('experience')->name('experiences.update');
            Route::delete('experiences/{experience}', [ExperienceController::class, 'destroy'])->whereNumber('experience')->name('experiences.destroy');

            Route::get('educations', [EducationController::class, 'index'])->name('educations.index');
            Route::post('educations', [EducationController::class, 'store'])->name('educations.store');
            Route::put('educations/{education}', [EducationController::class, 'update'])->whereNumber('education')->name('educations.update');
            Route::delete('educations/{education}', [EducationController::class, 'destroy'])->whereNumber('education')->name('educations.destroy');

            Route::get('consents', [ConsentController::class, 'index'])->name('consents.index');
            Route::put('consents/{type}', [ConsentController::class, 'update'])->name('consents.update');

            Route::post('contacts/{type}/request', [ContactController::class, 'request'])
                ->whereIn('type', ['email', 'phone'])->middleware('throttle:auth-send')->name('contacts.request');
            Route::post('contacts/{type}/verify', [ContactController::class, 'verify'])
                ->whereIn('type', ['email', 'phone'])->middleware('throttle:auth-verify')->name('contacts.verify');
        });
    });

    // Administration : équipe EDL avec double authentification activée.
    // Les modules d'administration (utilisateurs, modération, audit…) viendront ici.
    Route::prefix('admin')->name('admin.')->middleware(['auth:sanctum', 'active', 'staff'])->group(function () {
        Route::get('overview', fn () => \App\Http\Responses\ApiResponse::success(['status' => 'ok']))->name('overview');

        Route::middleware('can:features.manage')->prefix('features')->name('features.')->group(function () {
            Route::get('/', [FeatureFlagController::class, 'index'])->name('index');
            Route::put('{feature}', [FeatureFlagController::class, 'update'])->name('update');
            Route::get('{feature}/pilot', [FeatureFlagController::class, 'targets'])->name('pilot.index');
            Route::post('{feature}/pilot', [FeatureFlagController::class, 'addTarget'])->name('pilot.store');
            Route::delete('{feature}/pilot/{edlId}', [FeatureFlagController::class, 'removeTarget'])->name('pilot.destroy');
        });
    });
});
