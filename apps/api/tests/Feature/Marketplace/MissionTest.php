<?php

namespace Tests\Feature\Marketplace;

use App\Enums\OrganizationRole;
use App\Enums\PlatformRole;
use App\Models\Mission;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

class MissionTest extends MarketplaceTestCase
{
    public function test_a_client_drafts_then_publishes_a_mission_found_in_the_search_without_its_address(): void
    {
        $mission = $this->publishedMission();
        $this->assertSame('open', $mission->status->value);
        $this->assertMatchesRegularExpression('/^MIS-[A-Z0-9]{4}-[A-Z0-9]{4}$/', $mission->reference);

        $this->getJson('/api/v1/missions?q=installation')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.client.name', 'Grâce M.')
            ->assertJsonPath('data.0.budget.max', 600);

        $page = $this->getJson('/api/v1/missions/'.$mission->slug)->assertOk();
        $this->assertArrayNotHasKey('address', $page->json('data'));
        $this->assertStringNotContainsString('Huileries', $page->getContent());

        // Le client voit l'adresse dans sa gestion.
        Sanctum::actingAs($this->client);
        $this->getJson('/api/v1/manage/missions/'.$mission->public_id)->assertOk()->assertJsonPath('data.address', '12, avenue des Huileries');
    }

    public function test_publication_requires_a_clear_description_and_a_place(): void
    {
        Sanctum::actingAs($this->client);
        $id = $this->postJson('/api/v1/me/missions', $this->missionPayload(['description' => 'Courte description du besoin.', 'city_id' => null]))->assertCreated()->json('data.id');

        $this->postJson("/api/v1/manage/missions/{$id}/publish")->assertUnprocessable()
            ->assertJsonValidationErrors(['description', 'city_id']);

        $this->postJson('/api/v1/me/missions', $this->missionPayload(['budget_type' => 'fixed', 'budget_min' => null, 'budget_max' => null]))
            ->assertUnprocessable()->assertJsonValidationErrors('budget_max');
    }

    public function test_staff_and_unverified_accounts_cannot_publish(): void
    {
        $staff = $this->staff(PlatformRole::Moderator);
        Sanctum::actingAs($staff);
        $this->postJson('/api/v1/me/missions', $this->missionPayload())->assertForbidden()->assertJsonPath('code', 'staff_account');

        Sanctum::actingAs(User::factory()->unverified()->create());
        $this->postJson('/api/v1/me/missions', $this->missionPayload())->assertForbidden()->assertJsonPath('code', 'contact_unverified');
    }

    public function test_another_account_cannot_manage_my_mission(): void
    {
        $mission = $this->publishedMission();
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/v1/manage/missions/'.$mission->public_id)->assertNotFound();
        $this->putJson('/api/v1/manage/missions/'.$mission->public_id, ['title' => 'Piratage'])->assertNotFound();
        $this->getJson('/api/v1/manage/missions/'.$mission->public_id.'/quotes')->assertNotFound();
    }

    public function test_an_organization_team_manages_its_missions(): void
    {
        $owner = User::factory()->create();
        $company = $this->createOrganization($owner, ['name' => 'Kin Bâtiment']);
        $buyer = User::factory()->create();
        $this->addMember($company, $buyer, OrganizationRole::Recruiter);
        $member = User::factory()->create();
        $this->addMember($company, $member, OrganizationRole::Member);

        Sanctum::actingAs($owner);
        $id = $this->postJson('/api/v1/me/missions', $this->missionPayload(['organization_id' => $company->public_id]))->assertCreated()
            ->json('data.id');
        $this->postJson("/api/v1/manage/missions/{$id}/publish")->assertOk();

        $this->getJson('/api/v1/missions/'.$id)->assertJsonPath('data.client.name', 'Kin Bâtiment');

        Sanctum::actingAs($buyer);
        $this->getJson('/api/v1/manage/missions/'.$id)->assertOk();

        // Un simple membre ne gère pas les achats, et ne répond pas à la mission de sa propre organisation.
        Sanctum::actingAs($member);
        $this->getJson('/api/v1/manage/missions/'.$id)->assertNotFound();
        $member->assignRole(PlatformRole::Provider->value);
        $this->putJson('/api/v1/me/provider-profile', ['headline' => 'Électricien indépendant', 'category_ids' => [$this->electricity->id]])->assertOk();
        $this->postJson("/api/v1/missions/{$id}/quotes", ['amount' => 100, 'currency' => 'USD', 'delivery_days' => 5, 'message' => str_repeat('Proposition détaillée. ', 3)])
            ->assertUnprocessable()->assertJsonPath('code', 'own_mission');
    }

    public function test_invited_only_missions_are_hidden_from_the_search_and_reserved_to_guests(): void
    {
        $mission = $this->publishedMission(['visibility' => 'invited']);
        $this->getJson('/api/v1/missions')->assertJsonCount(0, 'data');

        $other = $this->makeProvider('Aline', 'Tshala');
        Sanctum::actingAs($other);
        $this->getJson('/api/v1/missions/'.$mission->public_id)->assertNotFound();

        Sanctum::actingAs($this->client);
        $this->postJson("/api/v1/manage/missions/{$mission->public_id}/invitations", ['edl_id' => $this->provider->edl_id])->assertOk();

        Sanctum::actingAs($this->provider);
        $this->getJson('/api/v1/me/mission-invitations')->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/missions/'.$mission->public_id)->assertOk()->assertJsonPath('data.viewer.invited', true)->assertJsonPath('data.viewer.quote_blocked', null);
        $this->quote($mission);

        Sanctum::actingAs($other);
        $this->postJson("/api/v1/missions/{$mission->public_id}/quotes", ['amount' => 100, 'currency' => 'USD', 'delivery_days' => 5, 'message' => str_repeat('Proposition détaillée. ', 3)])
            ->assertForbidden()->assertJsonPath('code', 'not_invited');
    }

    public function test_attachments_are_private_to_the_client_and_providers(): void
    {
        Storage::fake('local');
        $mission = $this->publishedMission();
        Sanctum::actingAs($this->client);
        $this->post("/api/v1/manage/missions/{$mission->public_id}/attachments", ['file' => UploadedFile::fake()->create('plan.pdf', 200, 'application/pdf')])->assertOk();
        $attachment = $mission->attachments()->firstOrFail();

        $url = "/api/v1/missions/{$mission->public_id}/attachments/{$attachment->id}";
        $this->get($url)->assertOk();

        Sanctum::actingAs($this->provider);
        $this->get($url)->assertOk();

        Sanctum::actingAs(User::factory()->create());
        $this->get($url)->assertForbidden();
    }

    public function test_cancelling_a_mission_warns_the_providers_who_answered(): void
    {
        $mission = $this->publishedMission();
        $quote = $this->quote($mission);

        Sanctum::actingAs($this->client);
        $this->postJson("/api/v1/manage/missions/{$mission->public_id}/cancel", ['reason' => 'Projet reporté'])->assertOk()->assertJsonPath('data.status', 'cancelled');

        $this->assertSame('rejected', $quote->fresh()->status->value);
        $this->getJson('/api/v1/missions')->assertJsonCount(0, 'data');
    }

    public function test_moderation_flags_money_requests_and_can_suspend(): void
    {
        $mission = $this->publishedMission(['description' => str_repeat('Travaux de câblage dans un entrepôt. ', 2).'Les candidats doivent payer des frais de dossier de 20 USD avant la mission.']);
        $this->assertSame('high', $mission->fresh()->review_risk);

        $moderator = $this->staff(PlatformRole::Moderator);
        Sanctum::actingAs($moderator);
        $this->getJson('/api/v1/admin/missions?risk=high')->assertOk()->assertJsonCount(1, 'data');
        $this->postJson("/api/v1/admin/missions/{$mission->public_id}/suspend", ['reason' => 'Argent demandé aux prestataires.'])->assertOk();

        $this->getJson('/api/v1/missions')->assertJsonCount(0, 'data');
        Sanctum::actingAs($this->client);
        $this->putJson('/api/v1/manage/missions/'.$mission->public_id, ['title' => 'Nouveau titre'])->assertStatus(423);
    }

    public function test_the_feature_switch_hides_the_whole_module(): void
    {
        app(\App\Services\Features\Features::class)->setMode('services', \App\Enums\FeatureMode::Off);
        $this->getJson('/api/v1/missions')->assertForbidden();
        $this->assertNull(Mission::first());
    }
}
