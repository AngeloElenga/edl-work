<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint_reports_api_and_database_status(): void
    {
        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertJsonPath('data.status', 'ok')
            ->assertJsonPath('data.api_version', 'v1')
            ->assertJsonPath('data.database', 'ok');
    }

    public function test_unknown_route_returns_json_404_even_without_accept_header(): void
    {
        $this->get('/api/v1/route-inexistante')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Ressource introuvable.', 'code' => 'not_found']);
    }

    public function test_private_route_requires_authentication(): void
    {
        $this->getJson('/api/v1/me')
            ->assertUnauthorized()
            ->assertJsonPath('code', 'unauthenticated');
    }

    public function test_validation_errors_use_the_common_format_in_french(): void
    {
        $this->getJson('/api/v1/geo/communes?district[]=x')
            ->assertUnprocessable()
            ->assertJsonPath('code', 'validation_failed')
            ->assertJsonPath('message', 'Les données envoyées sont invalides.')
            ->assertJsonPath('errors.district.0', 'Le champ district doit être une chaîne de caractères.');
    }

    public function test_wrong_http_method_returns_json_405(): void
    {
        $this->postJson('/api/v1/health')
            ->assertStatus(405)
            ->assertJsonPath('code', 'method_not_allowed');
    }

    public function test_suspended_account_is_blocked_even_with_a_valid_token(): void
    {
        Sanctum::actingAs(User::factory()->suspended()->create());

        $this->getJson('/api/v1/me')
            ->assertForbidden()
            ->assertJsonPath('code', 'account_inactive');
    }
}
