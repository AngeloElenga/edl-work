<?php

namespace Tests\Feature\Api;

use App\Models\Commune;
use Database\Seeders\KinshasaCommunesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GeoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(KinshasaCommunesSeeder::class);
    }

    public function test_the_24_communes_of_kinshasa_are_listed_alphabetically(): void
    {
        $response = $this->getJson('/api/v1/geo/communes')->assertOk()->assertJsonCount(24, 'data');

        $names = collect($response->json('data'))->pluck('name');
        $this->assertSame($names->sort()->values()->all(), $names->all());
        $this->assertContains('Gombe', $names);
    }

    public function test_communes_can_be_filtered_by_district(): void
    {
        $this->getJson('/api/v1/geo/communes?district=Tshangu')
            ->assertOk()
            ->assertJsonCount(5, 'data');
    }

    public function test_quartiers_of_a_commune_are_returned_by_slug(): void
    {
        $gombe = Commune::where('slug', 'gombe')->firstOrFail();
        $gombe->quartiers()->create(['name' => 'Golf', 'slug' => 'golf']);

        $this->getJson('/api/v1/geo/communes/gombe/quartiers')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Golf');
    }

    public function test_seeder_can_run_twice_without_duplicates(): void
    {
        $this->seed(KinshasaCommunesSeeder::class);

        $this->assertSame(24, Commune::count());
    }
}
