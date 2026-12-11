<?php

namespace Tests\Feature\Marketplace;

use App\Models\ServiceReview;
use App\Notifications\ServiceNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

class DeliveryTest extends MarketplaceTestCase
{
    public function test_milestones_are_delivered_reviewed_and_the_contract_completes(): void
    {
        Storage::fake('local');
        $contract = $this->activeContract();
        [$first, $second] = $contract->milestones()->get()->all();

        Sanctum::actingAs($this->provider);
        $this->post("/api/v1/milestones/{$first->public_id}/deliver", [
            'message' => 'Tableau posé et câblage tiré. Photos jointes.',
            'files' => [UploadedFile::fake()->image('tableau.jpg')],
            'links' => ['https://example.com/rapport'],
        ])->assertOk()->assertJsonPath('data.milestones.0.status', 'submitted');
        Notification::assertSentTo($this->client, ServiceNotification::class, fn ($n) => $n->event === ServiceNotification::DELIVERED);

        // Le prestataire ne valide pas lui-même.
        $this->postJson("/api/v1/milestones/{$first->public_id}/approve")->assertForbidden();

        Sanctum::actingAs($this->client);
        $this->postJson("/api/v1/milestones/{$first->public_id}/revision", ['reason' => 'trop court'])->assertUnprocessable();
        $this->postJson("/api/v1/milestones/{$first->public_id}/revision", ['reason' => 'Il manque le disjoncteur différentiel de la cuisine.'])
            ->assertOk()->assertJsonPath('data.milestones.0.status', 'revision_requested');

        Sanctum::actingAs($this->provider);
        $this->postJson("/api/v1/milestones/{$first->public_id}/deliver", ['message' => 'Disjoncteur différentiel de la cuisine ajouté et testé.'])->assertOk();

        Sanctum::actingAs($this->client);
        $this->postJson("/api/v1/milestones/{$first->public_id}/approve")->assertOk()->assertJsonPath('data.milestones.0.status', 'approved');
        $this->postJson("/api/v1/milestones/{$first->public_id}/payment-declared", ['method' => 'mobile_money', 'reference' => 'MP2412'])->assertOk()
            ->assertJsonPath('data.milestones.0.payment.status', 'declared');

        Sanctum::actingAs($this->provider);
        $this->postJson("/api/v1/milestones/{$first->public_id}/payment-confirmed")->assertOk()->assertJsonPath('data.milestones.0.payment.status', 'confirmed');
        $this->postJson("/api/v1/milestones/{$second->public_id}/deliver", ['message' => 'Prises et éclairage installés, essais réalisés.'])->assertOk();

        Sanctum::actingAs($this->client);
        $this->postJson("/api/v1/milestones/{$second->public_id}/approve")->assertOk()->assertJsonPath('data.status', 'completed');
        $this->assertSame('completed', $contract->mission->fresh()->status->value);
        $this->assertSame(1, $this->provider->providerProfile->fresh()->completed_contracts);

        // Fichiers livrés : réservés aux parties.
        $file = \App\Models\DeliverableFile::firstOrFail();
        $this->get("/api/v1/deliverable-files/{$file->id}")->assertOk();
        Sanctum::actingAs(\App\Models\User::factory()->create());
        $this->get("/api/v1/deliverable-files/{$file->id}")->assertNotFound();
    }

    public function test_reviews_are_published_together_or_after_fourteen_days(): void
    {
        $contract = $this->activeContract();
        Sanctum::actingAs($this->provider);
        foreach ($contract->milestones as $milestone) {
            $this->postJson("/api/v1/milestones/{$milestone->public_id}/deliver", ['message' => 'Travail réalisé conformément au devis.'])->assertOk();
        }
        Sanctum::actingAs($this->client);
        foreach ($contract->milestones as $milestone) {
            $this->postJson("/api/v1/milestones/{$milestone->public_id}/approve")->assertOk();
        }

        $this->postJson("/api/v1/contracts/{$contract->public_id}/review", ['rating' => 5, 'comment' => 'Travail propre et ponctuel.'])->assertCreated()
            ->assertJsonPath('data.published', false);
        $this->postJson("/api/v1/contracts/{$contract->public_id}/review", ['rating' => 4])->assertStatus(409);
        $this->getJson("/api/v1/providers/{$this->provider->edl_id}/reviews")->assertOk()->assertJsonCount(0, 'data');

        Sanctum::actingAs($this->provider);
        $this->postJson("/api/v1/contracts/{$contract->public_id}/review", ['rating' => 5, 'comment' => 'Client clair et réactif.'])->assertCreated()
            ->assertJsonPath('data.published', true);

        $page = $this->getJson("/api/v1/providers/{$this->provider->edl_id}")->assertOk()->assertJsonPath('data.rating.count', 1);
        // JSON ne distingue pas 5 et 5.0 : on compare la valeur.
        $this->assertEquals(5, $page->json('data.rating.average'));
        $this->getJson("/api/v1/providers/{$this->provider->edl_id}/reviews")->assertJsonCount(1, 'data')->assertJsonPath('data.0.author', 'Grâce M.');

        // Un avis resté seul paraît après 14 jours.
        $lonely = ServiceReview::first();
        $lonely->forceFill(['published_at' => null, 'created_at' => now()->subDays(15)])->save();
        $this->artisan('services:remind')->assertSuccessful();
        $this->assertNotNull($lonely->fresh()->published_at);
    }

    public function test_a_contract_in_progress_can_be_cancelled_with_a_reason(): void
    {
        $contract = $this->activeContract();

        Sanctum::actingAs($this->client);
        $this->postJson("/api/v1/contracts/{$contract->public_id}/cancel", ['reason' => 'court'])->assertUnprocessable();
        $this->postJson("/api/v1/contracts/{$contract->public_id}/cancel", ['reason' => 'Le chantier est reporté à l’année prochaine.'])->assertOk()
            ->assertJsonPath('data.status', 'cancelled');
        Notification::assertSentTo($this->provider, ServiceNotification::class, fn ($n) => $n->event === ServiceNotification::CONTRACT_CANCELLED);

        $milestone = $contract->milestones()->first();
        Sanctum::actingAs($this->provider);
        $this->postJson("/api/v1/milestones/{$milestone->public_id}/deliver", ['message' => 'Livraison après annulation du contrat.'])->assertUnprocessable();
    }

    public function test_the_provider_checks_in_on_site_with_the_client_qr(): void
    {
        $contract = $this->activeContract();

        Sanctum::actingAs($this->provider);
        $this->getJson("/api/v1/contracts/{$contract->public_id}/qr")->assertForbidden();

        Sanctum::actingAs($this->client);
        $token = $this->getJson("/api/v1/contracts/{$contract->public_id}/qr")->assertOk()->json('data.token');

        $intruder = $this->makeProvider('Aline', 'Tshala');
        Sanctum::actingAs($intruder);
        $this->postJson('/api/v1/contracts/check-in', ['token' => $token])->assertForbidden();

        Sanctum::actingAs($this->provider);
        $this->postJson('/api/v1/contracts/check-in', ['token' => $token, 'latitude' => -4.3251, 'longitude' => 15.3221])->assertOk()
            ->assertJsonPath('data.contract_id', $contract->public_id);
        $this->assertLessThan(50, $contract->checkIns()->first()->distance_m);
        $this->postJson('/api/v1/contracts/check-in', ['token' => $token])->assertStatus(409);
        Notification::assertSentTo($this->client, ServiceNotification::class, fn ($n) => $n->event === ServiceNotification::PROVIDER_ARRIVED);

        $this->postJson('/api/v1/contracts/check-in', ['token' => 'faux.jeton'])->assertUnprocessable()->assertJsonPath('code', 'qr_invalid');
    }
}
