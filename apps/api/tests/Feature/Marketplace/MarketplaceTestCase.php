<?php

namespace Tests\Feature\Marketplace;

use App\Enums\FeatureMode;
use App\Models\City;
use App\Models\Contract;
use App\Models\Mission;
use App\Models\Quote;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Services\Features\Features;
use Database\Seeders\ServiceCategorySeeder;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Organizations\OrganizationTestCase;

abstract class MarketplaceTestCase extends OrganizationTestCase
{
    protected User $client;

    protected User $provider;

    protected ServiceCategory $electricity;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ServiceCategorySeeder::class);
        app(Features::class)->setMode('services', FeatureMode::On);

        $this->electricity = ServiceCategory::where('slug', 'electricite-et-energie-solaire')->firstOrFail();
        $this->client = User::factory()->create(['first_name' => 'Grâce', 'last_name' => 'Mbuyi']);
        $this->provider = $this->makeProvider('Patrick', 'Kabongo');
    }

    protected function makeProvider(string $first = 'Jean', string $last = 'Lukusa', array $profile = []): User
    {
        $user = User::factory()->create(['first_name' => $first, 'last_name' => $last]);
        Sanctum::actingAs($user);
        $this->putJson('/api/v1/me/provider-profile', array_merge([
            'headline' => 'Électricien bâtiment, 8 ans d’expérience',
            'category_ids' => [$this->electricity->id],
            'city_id' => $this->kinshasa(),
            'availability' => 'available',
        ], $profile))->assertOk();

        return $user->fresh();
    }

    protected function kinshasa(): int
    {
        return City::where('slug', 'kinshasa')->value('id');
    }

    protected function missionPayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Installation électrique d’un appartement',
            'description' => str_repeat('Refaire toute l’installation électrique d’un appartement de trois pièces à Limete. ', 2),
            'category_id' => $this->electricity->id,
            'skills' => ['Électricité bâtiment'],
            'budget_type' => 'fixed',
            'budget_min' => 300,
            'budget_max' => 600,
            'currency' => 'USD',
            'workplace' => 'on_site',
            'city_id' => $this->kinshasa(),
            'address' => '12, avenue des Huileries',
            'latitude' => -4.3250,
            'longitude' => 15.3220,
        ], $overrides);
    }

    protected function publishedMission(array $overrides = [], ?User $client = null): Mission
    {
        Sanctum::actingAs($client ?? $this->client);
        $id = $this->postJson('/api/v1/me/missions', $this->missionPayload($overrides))->assertCreated()->json('data.id');
        $this->postJson("/api/v1/manage/missions/{$id}/publish")->assertOk();

        return Mission::where('public_id', $id)->firstOrFail();
    }

    protected function quote(Mission $mission, ?User $provider = null, array $overrides = []): Quote
    {
        Sanctum::actingAs($provider ?? $this->provider);
        $id = $this->postJson("/api/v1/missions/{$mission->public_id}/quotes", array_merge([
            'amount' => 500,
            'currency' => 'USD',
            'delivery_days' => 10,
            'message' => 'Je remplace le tableau, le câblage et les prises, avec du matériel aux normes. Visite préalable comprise.',
            'milestones' => [
                ['title' => 'Tableau et câblage', 'amount' => 300, 'due_in_days' => 6],
                ['title' => 'Prises, éclairage et essais', 'amount' => 200, 'due_in_days' => 10],
            ],
            'warranty' => 'Six mois sur la main-d’œuvre.',
        ], $overrides))->assertCreated()->json('data.id');

        return Quote::where('public_id', $id)->firstOrFail();
    }

    /** Devis accepté par le client et contrat signé par le prestataire. */
    protected function activeContract(?Mission $mission = null): Contract
    {
        $mission ??= $this->publishedMission();
        $quote = $this->quote($mission);

        Sanctum::actingAs($this->client);
        $id = $this->postJson("/api/v1/quotes/{$quote->public_id}/accept", ['accept_terms' => true])->assertCreated()->json('data.id');
        $contract = Contract::where('public_id', $id)->firstOrFail();

        Sanctum::actingAs($this->provider);
        $this->postJson("/api/v1/contracts/{$id}/sign", ['accept_terms' => true, 'terms_hash' => $contract->terms_hash])->assertOk();

        return $contract->fresh();
    }
}
