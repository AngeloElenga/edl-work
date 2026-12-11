<?php

namespace Tests\Feature\Marketplace;

use App\Enums\PlatformRole;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

class ProviderTest extends MarketplaceTestCase
{
    public function test_creating_a_provider_profile_adds_the_provider_role_and_lists_it(): void
    {
        $this->assertTrue($this->provider->hasRole(PlatformRole::Provider->value));

        Sanctum::actingAs($this->provider);
        $this->getJson('/api/v1/me')->assertJsonPath('data.capabilities.provide', true);

        $this->getJson('/api/v1/providers?category_id='.$this->electricity->id)->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.headline', 'Électricien bâtiment, 8 ans d’expérience');
        $this->getJson('/api/v1/providers/'.$this->provider->edl_id)->assertOk()->assertJsonPath('data.categories.0.id', $this->electricity->id);

        // Masqué de l'annuaire à sa demande.
        $this->putJson('/api/v1/me/provider-profile', ['is_listed' => false])->assertOk();
        $this->getJson('/api/v1/providers')->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/providers/'.$this->provider->edl_id)->assertNotFound();
    }

    public function test_portfolio_items_with_photos(): void
    {
        Storage::fake('public');
        Sanctum::actingAs($this->provider);

        $this->post('/api/v1/me/provider-profile/portfolio', [
            'title' => 'Rénovation électrique d’un hôtel à Gombe',
            'image' => UploadedFile::fake()->image('hotel.jpg', 800, 600),
            'completed_on' => '2026-03-10',
        ])->assertCreated()->assertJsonCount(1, 'data.portfolio');

        $item = $this->provider->providerProfile->portfolio()->first();
        $this->assertNotNull($item->image_path);
        Storage::disk('public')->assertExists($item->image_path);

        $this->deleteJson("/api/v1/me/provider-profile/portfolio/{$item->id}")->assertOk()->assertJsonCount(0, 'data.portfolio');
        Storage::disk('public')->assertMissing($item->image_path);
    }

    public function test_staff_cannot_become_providers(): void
    {
        Sanctum::actingAs($this->staff(PlatformRole::Moderator));
        $this->putJson('/api/v1/me/provider-profile', ['headline' => 'Électricien du week-end', 'category_ids' => [$this->electricity->id]])
            ->assertForbidden();
    }

    public function test_suggestions_match_missions_and_providers_with_explained_criteria(): void
    {
        $mission = $this->publishedMission();

        Sanctum::actingAs($this->provider);
        $this->getJson('/api/v1/me/mission-suggestions')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $mission->public_id)
            ->assertJsonPath('data.0.match.criteria.0.key', 'category');

        Sanctum::actingAs($this->client);
        $suggested = $this->getJson("/api/v1/manage/missions/{$mission->public_id}/suggested-providers")->assertOk()->json('data');
        $this->assertSame($this->provider->edl_id, $suggested[0]['edl_id']);
        $this->assertGreaterThan(0, $suggested[0]['match']['score']);

        // Une fois le devis envoyé, la mission ne lui est plus suggérée.
        $this->quote($mission);
        Sanctum::actingAs($this->provider);
        $this->getJson('/api/v1/me/mission-suggestions')->assertJsonCount(0, 'data');
    }

    public function test_reports_can_target_a_mission(): void
    {
        $mission = $this->publishedMission();
        Sanctum::actingAs(User::factory()->create());
        $this->postJson('/api/v1/reports', ['subject_type' => 'mission', 'subject_id' => $mission->public_id, 'reason' => 'scam', 'description' => 'Demande d’argent.'])
            ->assertCreated();
    }
}
