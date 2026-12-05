<?php

namespace Tests\Feature\Api;

use App\Enums\PlatformRole;
use App\Models\City;
use App\Models\Commune;
use App\Models\Province;
use App\Models\Quartier;
use App\Models\User;
use App\Support\Totp;
use Database\Seeders\GeographySeeder;
use Database\Seeders\KinshasaQuartiersSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class GeoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(GeographySeeder::class);
    }

    public function test_the_26_provinces_and_their_cities_are_listed(): void
    {
        $this->getJson('/api/v1/geo/provinces')->assertOk()->assertJsonCount(26, 'data');

        // Les 26 chefs-lieux sont présents.
        $this->assertSame(26, City::where('is_capital', true)->count());
        $this->assertSame(34, City::where('kind', 'ville')->count());

        $this->getJson('/api/v1/geo/cities?province=haut-katanga')
            ->assertOk()
            ->assertJsonPath('data.0.province', 'Haut-Katanga')
            ->assertJsonFragment(['name' => 'Lubumbashi', 'is_capital' => true]);
    }

    public function test_communes_are_listed_by_city_and_district(): void
    {
        $response = $this->getJson('/api/v1/geo/communes?city=kinshasa')->assertOk()->assertJsonCount(24, 'data');
        $names = collect($response->json('data'))->pluck('name');
        $this->assertSame($names->sort()->values()->all(), $names->all());

        $this->getJson('/api/v1/geo/communes?city=lubumbashi')->assertOk()->assertJsonCount(7, 'data');
        $this->getJson('/api/v1/geo/communes?city=kinshasa&district=Tshangu')->assertOk()->assertJsonCount(5, 'data');

        // Même nom, villes différentes : deux communes distinctes.
        $this->assertSame(2, Commune::where('slug', 'kalamu')->count());
    }

    public function test_quartiers_of_a_commune_are_returned_by_id(): void
    {
        $gombe = Commune::where('slug', 'gombe')->firstOrFail();
        $gombe->quartiers()->create(['name' => 'Golf', 'slug' => 'golf']);

        $this->getJson("/api/v1/geo/communes/{$gombe->id}/quartiers")
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Golf');
    }

    public function test_the_365_official_quartiers_of_kinshasa_are_seeded_idempotently(): void
    {
        $this->seed(KinshasaQuartiersSeeder::class);
        $this->seed(KinshasaQuartiersSeeder::class);
        $this->seed(GeographySeeder::class);

        $this->assertSame(365, Quartier::count());
        $this->assertSame(46, Commune::where('slug', 'kimbanseke')->firstOrFail()->quartiers()->count());
        $this->assertSame(26, Province::count());
    }

    public function test_geo_managers_can_complete_the_referential(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole(PlatformRole::Admin->value);
        $admin->forceFill(['two_factor_secret' => Totp::generateSecret(), 'two_factor_confirmed_at' => now()])->save();
        Sanctum::actingAs($admin);

        $province = Province::where('slug', 'kongo-central')->firstOrFail();

        $cityId = $this->postJson('/api/v1/admin/geo/cities', ['province_id' => $province->id, 'name' => 'Mbanza-Ngungu', 'kind' => 'cite'])
            ->assertCreated()->json('data.id');

        $communeId = $this->postJson("/api/v1/admin/geo/cities/{$cityId}/communes", ['name' => 'Ngungu'])
            ->assertCreated()->json('data.id');

        $this->postJson("/api/v1/admin/geo/cities/{$cityId}/communes", ['name' => 'Ngungu'])->assertUnprocessable();

        $this->postJson("/api/v1/admin/geo/communes/{$communeId}/quartiers", ['names' => ['Disengomoka', 'Disengomoka', 'Gare']])
            ->assertCreated()->assertJsonCount(2, 'data');

        $this->assertDatabaseHas('audit_logs', ['action' => 'geo.city.created']);
    }

    public function test_other_users_cannot_change_the_referential(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/admin/geo/cities', ['province_id' => 1, 'name' => 'X', 'kind' => 'cite'])->assertForbidden();
    }
}
