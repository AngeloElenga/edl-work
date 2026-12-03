<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Schema::defaultStringLength(191);

        // En développement : signale les requêtes N+1, les attributs inexistants
        // et les affectations de masse silencieusement ignorées.
        Model::shouldBeStrict(! $this->app->isProduction());

        JsonResource::withoutWrapping();

        $this->configureRateLimiting();
    }

    private function configureRateLimiting(): void
    {
        // Limite générale de l'API.
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(120)->by($request->user()?->getAuthIdentifier() ?: $request->ip());
        });

        // Connexion, inscription, envoi d'OTP : limites strictes contre les abus.
        RateLimiter::for('auth', function (Request $request) {
            $identifier = strtolower((string) ($request->input('email') ?? $request->input('phone') ?? ''));

            return [
                Limit::perMinute(10)->by($request->ip()),
                Limit::perMinute(5)->by('auth:'.$identifier.'|'.$request->ip()),
            ];
        });
    }
}
