<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use App\Services\Sms\LogSmsSender;
use App\Services\Sms\SmsSender;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(SmsSender::class, function () {
            return match (config('edl.sms.driver')) {
                // Les fournisseurs réels seront ajoutés ici.
                default => new LogSmsSender,
            };
        });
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

        // Envoi de code, inscription, connexion par mot de passe : limites strictes contre les abus.
        RateLimiter::for('auth-send', function (Request $request) {
            $identifier = mb_strtolower(trim((string) ($request->input('identifier') ?? $request->input('phone') ?? $request->input('email') ?? '')));

            return [
                Limit::perMinute(10)->by('auth-send-ip:'.$request->ip()),
                Limit::perMinute(5)->by('auth-send-id:'.$identifier.'|'.$request->ip()),
            ];
        });

        // Vérification de code : le nombre d'essais par code est aussi limité par OtpService.
        RateLimiter::for('auth-verify', function (Request $request) {
            return Limit::perMinute(20)->by('auth-verify-ip:'.$request->ip());
        });
    }
}
