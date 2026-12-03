<?php

namespace Tests\Feature\Auth;

use App\Notifications\OtpCodeNotification;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

abstract class AuthTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        Notification::fake();
    }

    /** Dernier code OTP envoyé à cet e-mail ou ce numéro. */
    protected function lastCodeSentTo(string $destination): string
    {
        $code = null;

        Notification::assertSentOnDemand(
            OtpCodeNotification::class,
            function (OtpCodeNotification $notification, array $channels, AnonymousNotifiable $notifiable) use ($destination, &$code) {
                if (in_array($destination, $notifiable->routes, true)) {
                    $code = $notification->code;

                    return true;
                }

                return false;
            },
        );

        return $code;
    }

    /** Simule une nouvelle requête HTTP indépendante (le garde d'authentification ne garde pas l'utilisateur en mémoire). */
    protected function freshRequest(): static
    {
        $this->app['auth']->forgetGuards();

        return $this;
    }

    protected function registrationPayload(array $overrides = []): array
    {
        return array_merge([
            'first_name' => 'Grâce',
            'last_name' => 'Mbuyi',
            'phone' => '0812345678',
            'password' => 'MotDePasse2026',
            'profiles' => ['candidate'],
            'terms' => true,
        ], $overrides);
    }
}
