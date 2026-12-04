<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordChangeTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_current_password_is_required_and_other_devices_are_logged_out(): void
    {
        $user = User::factory()->create(['password' => 'Ancien123']);
        $user->createToken('autre appareil');
        $current = $user->createToken('cet appareil')->plainTextToken;
        $headers = ['Authorization' => 'Bearer '.$current];

        $this->putJson('/api/v1/auth/password', ['current_password' => 'Mauvais1', 'password' => 'Nouveau456', 'password_confirmation' => 'Nouveau456'], $headers)
            ->assertUnprocessable()
            ->assertJsonPath('errors.current_password.0', 'Le mot de passe actuel est incorrect.');

        $this->putJson('/api/v1/auth/password', ['current_password' => 'Ancien123', 'password' => 'court', 'password_confirmation' => 'court'], $headers)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->putJson('/api/v1/auth/password', ['current_password' => 'Ancien123', 'password' => 'Nouveau456', 'password_confirmation' => 'Nouveau456'], $headers)
            ->assertOk();

        $this->assertTrue(Hash::check('Nouveau456', $user->fresh()->password));
        $this->assertSame(1, $user->tokens()->count());
        $this->getJson('/api/v1/me', $headers)->assertOk()->assertJsonPath('data.has_password', true);
    }

    public function test_an_account_without_password_can_define_one(): void
    {
        $user = User::factory()->create(['password' => null]);
        $token = $user->createToken('téléphone')->plainTextToken;

        $this->getJson('/api/v1/me', ['Authorization' => 'Bearer '.$token])->assertJsonPath('data.has_password', false);

        $this->putJson('/api/v1/auth/password', ['password' => 'Premier789', 'password_confirmation' => 'Premier789'], ['Authorization' => 'Bearer '.$token])
            ->assertOk();

        $this->assertTrue(Hash::check('Premier789', $user->fresh()->password));
    }
}
