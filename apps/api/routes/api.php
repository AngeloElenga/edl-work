<?php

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

    // Authentifié
    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::get('me', MeController::class)->name('me');
    });
});
