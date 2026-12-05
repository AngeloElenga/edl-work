<?php

namespace Tests\Feature\Jobs;

use App\Models\City;
use App\Models\Commune;
use App\Models\JobOffer;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

/** Localisation dans toute la RDC : ville, commune, quartier et localité libre. */
class LocationTest extends JobTestCase
{
    private function city(string $slug): City
    {
        return City::where('slug', $slug)->firstOrFail();
    }

    private function commune(string $city, string $slug): Commune
    {
        return Commune::where('city_id', $this->city($city)->id)->where('slug', $slug)->firstOrFail();
    }

    public function test_the_city_is_deduced_from_the_commune(): void
    {
        $job = $this->publishedJob(['commune_id' => $this->commune('lubumbashi', 'kenya')->id, 'latitude' => null, 'longitude' => null]);

        $this->assertSame($this->city('lubumbashi')->id, $job->city_id);
        $this->getJson("/api/v1/jobs/{$job->slug}")
            ->assertOk()
            ->assertJsonPath('data.location.city', 'Lubumbashi')
            ->assertJsonPath('data.location.commune', 'Kenya');
    }

    public function test_a_commune_must_belong_to_the_chosen_city(): void
    {
        Sanctum::actingAs($this->recruiter);

        $this->postJson('/api/v1/organizations/'.$this->company->public_id.'/jobs', $this->jobPayload([
            'city_id' => $this->city('goma')->id,
            'commune_id' => $this->commune('kinshasa', 'gombe')->id,
        ]))->assertUnprocessable()->assertJsonValidationErrors(['commune_id']);
    }

    public function test_a_city_without_listed_communes_and_a_free_locality_are_accepted(): void
    {
        $uvira = $this->publishedJob(['commune_id' => null, 'city_id' => $this->city('uvira')->id, 'latitude' => null, 'longitude' => null]);
        $this->assertSame('Uvira', $this->getJson("/api/v1/jobs/{$uvira->slug}")->json('data.location.city'));

        $elsewhere = $this->publishedJob(['commune_id' => null, 'locality' => 'Mbanza-Ngungu', 'latitude' => null, 'longitude' => null]);
        $this->assertSame('Mbanza-Ngungu', $this->getJson("/api/v1/jobs/{$elsewhere->slug}")->json('data.location.city'));
    }

    public function test_jobs_are_filtered_by_city_and_province_with_remote_jobs_kept(): void
    {
        $this->publishedJob(['title' => 'Comptable Kinshasa']);
        $this->publishedJob(['title' => 'Comptable Bukavu', 'commune_id' => $this->commune('bukavu', 'ibanda')->id, 'latitude' => null, 'longitude' => null]);
        $this->publishedJob(['title' => 'Rédacteur à distance', 'workplace_type' => 'remote', 'commune_id' => null, 'latitude' => null, 'longitude' => null]);

        $titles = fn (string $query) => collect($this->getJson('/api/v1/jobs?'.$query)->assertOk()->json('data'))->pluck('title')->sort()->values()->all();

        $this->assertSame(['Comptable Bukavu', 'Rédacteur à distance'], $titles('city_id='.$this->city('bukavu')->id));
        $this->assertSame(['Comptable Bukavu', 'Rédacteur à distance'], $titles('province_id='.$this->city('bukavu')->province_id));
        $this->assertSame(['Comptable Kinshasa', 'Rédacteur à distance'], $titles('city_id='.$this->city('kinshasa')->id));
    }

    public function test_changing_city_clears_a_commune_that_no_longer_matches(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $masina = $this->commune('kinshasa', 'masina');

        $this->putJson('/api/v1/me/profile', ['commune_id' => $masina->id, 'quartier_name' => 'Petro-Congo'])
            ->assertOk()
            ->assertJsonPath('data.location.city', 'Kinshasa');

        $this->putJson('/api/v1/me/profile', ['city_id' => $this->city('goma')->id])
            ->assertOk()
            ->assertJsonPath('data.location.city', 'Goma')
            ->assertJsonPath('data.location.commune', null)
            ->assertJsonPath('data.location.quartier', null);
    }

    public function test_the_job_location_is_kept_when_other_fields_change(): void
    {
        $job = $this->publishedJob(['commune_id' => $this->commune('lubumbashi', 'kenya')->id]);
        Sanctum::actingAs($this->recruiter);

        $this->putJson("/api/v1/manage/jobs/{$job->public_id}", ['title' => 'Électricien industriel'])->assertOk();

        $job = JobOffer::find($job->id);
        $this->assertSame($this->city('lubumbashi')->id, $job->city_id);
        $this->assertSame($this->commune('lubumbashi', 'kenya')->id, $job->commune_id);
    }
}
