<?php

namespace Tests\Feature\Marketplace;

use App\Enums\PlatformRole;
use App\Models\Dispute;
use App\Models\User;
use App\Notifications\ServiceNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

class DisputeTest extends MarketplaceTestCase
{
    public function test_a_dispute_freezes_the_work_until_the_mediation_decides(): void
    {
        Storage::fake('local');
        $contract = $this->activeContract();
        $milestone = $contract->milestones()->first();

        Sanctum::actingAs($this->client);
        $id = $this->post("/api/v1/contracts/{$contract->public_id}/disputes", [
            'reason' => 'delay',
            'description' => 'Le prestataire ne vient plus depuis deux semaines malgré mes relances.',
            'desired_outcome' => 'Reprise des travaux sous une semaine.',
            'milestone_id' => $milestone->public_id,
            'evidence' => UploadedFile::fake()->image('chantier.jpg'),
        ])->assertCreated()->assertJsonPath('data.status', 'open')->json('data.id');

        $this->assertSame('disputed', $contract->fresh()->status->value);
        Notification::assertSentTo($this->provider, ServiceNotification::class, fn ($n) => $n->event === ServiceNotification::DISPUTE_OPENED);

        Sanctum::actingAs($this->provider);
        $this->postJson("/api/v1/milestones/{$milestone->public_id}/deliver", ['message' => 'Livraison pendant le litige.'])->assertUnprocessable()->assertJsonPath('code', 'disputed');
        $this->postJson("/api/v1/contracts/{$contract->public_id}/disputes", ['reason' => 'payment', 'description' => str_repeat('Contre-litige du prestataire. ', 2), 'desired_outcome' => 'Être payé.'])
            ->assertStatus(409);
        $this->postJson("/api/v1/disputes/{$id}/messages", ['body' => 'J’étais malade, je reprends lundi.'])->assertOk();
        // Seule la personne qui a ouvert le litige le retire.
        $this->postJson("/api/v1/disputes/{$id}/withdraw")->assertForbidden();

        // Un modérateur ordinaire ne voit pas les litiges d'un autre ; un médiateur, si.
        Sanctum::actingAs(User::factory()->create());
        $this->getJson("/api/v1/contracts/{$contract->public_id}/dispute")->assertNotFound();

        $mediator = $this->staff(PlatformRole::Moderator);
        Sanctum::actingAs($mediator);
        $this->getJson('/api/v1/admin/disputes')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/v1/admin/disputes/{$id}")->assertOk()->assertJsonPath('data.dispute.id', $id);
        $this->postJson("/api/v1/admin/disputes/{$id}/messages", ['body' => 'Merci à vous deux. Pouvez-vous convenir d’une date de reprise ?'])->assertOk()
            ->assertJsonPath('data.status', 'mediation');
        $this->postJson("/api/v1/admin/disputes/{$id}/resolve", [
            'outcome' => 'agreement',
            'resolution' => 'Les parties conviennent d’une reprise des travaux lundi et d’une fin sous dix jours.',
            'contract_action' => 'resume',
        ])->assertOk()->assertJsonPath('data.status', 'resolved');

        $this->assertSame('active', $contract->fresh()->status->value);
        Notification::assertSentTo($this->client, ServiceNotification::class, fn ($n) => $n->event === ServiceNotification::DISPUTE_RESOLVED);
        $this->assertDatabaseHas('audit_logs', ['action' => 'dispute.resolved']);
    }

    public function test_the_opener_can_withdraw_and_a_finance_agent_cannot_mediate(): void
    {
        $contract = $this->activeContract();
        Sanctum::actingAs($this->provider);
        $id = $this->postJson("/api/v1/contracts/{$contract->public_id}/disputes", [
            'reason' => 'payment', 'description' => 'Le premier jalon est validé mais le règlement n’est pas arrivé.', 'desired_outcome' => 'Recevoir le règlement.',
        ])->assertCreated()->json('data.id');

        Sanctum::actingAs($this->staff(PlatformRole::FinanceAgent));
        $this->getJson('/api/v1/admin/disputes')->assertForbidden();

        Sanctum::actingAs($this->provider);
        $this->postJson("/api/v1/disputes/{$id}/withdraw")->assertOk()->assertJsonPath('data.status', 'withdrawn');
        $this->assertSame('active', $contract->fresh()->status->value);
    }

    public function test_the_mediation_can_cancel_the_contract(): void
    {
        $contract = $this->activeContract();
        Sanctum::actingAs($this->client);
        $id = $this->postJson("/api/v1/contracts/{$contract->public_id}/disputes", [
            'reason' => 'abandonment', 'description' => 'Le prestataire a abandonné le chantier sans prévenir depuis un mois.', 'desired_outcome' => 'Annuler le contrat.',
        ])->assertCreated()->json('data.id');

        Sanctum::actingAs($this->staff(PlatformRole::Admin));
        $this->postJson("/api/v1/admin/disputes/{$id}/resolve", [
            'outcome' => 'client',
            'resolution' => 'Abandon constaté : le contrat est annulé, aucun jalon n’était validé.',
            'contract_action' => 'cancel',
        ])->assertOk();

        $this->assertSame('cancelled', $contract->fresh()->status->value);
        $this->assertSame('cancelled', $contract->mission->fresh()->status->value);
        $this->assertSame('resolved', Dispute::where('public_id', $id)->firstOrFail()->status->value);
    }
}
