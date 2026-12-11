<?php

namespace Tests\Feature\Marketplace;

use App\Models\Contract;
use App\Models\User;
use App\Notifications\ServiceNotification;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;

class QuoteContractTest extends MarketplaceTestCase
{
    public function test_a_provider_sends_one_comparable_quote_and_the_client_is_notified(): void
    {
        $mission = $this->publishedMission();
        $quote = $this->quote($mission);

        $this->assertCount(2, $quote->milestones);
        Notification::assertSentTo($this->client, ServiceNotification::class, fn ($n) => $n->event === ServiceNotification::QUOTE_RECEIVED);

        Sanctum::actingAs($this->provider);
        $this->postJson("/api/v1/missions/{$mission->public_id}/quotes", ['amount' => 400, 'currency' => 'USD', 'delivery_days' => 8, 'message' => str_repeat('Autre proposition détaillée. ', 3)])
            ->assertStatus(409)->assertJsonPath('code', 'already_quoted');

        // Le client compare : correspondance expliquée pour chaque prestataire.
        Sanctum::actingAs($this->client);
        $this->getJson("/api/v1/manage/missions/{$mission->public_id}/quotes")->assertOk()
            ->assertJsonPath('data.0.amount', 500)
            ->assertJsonPath('data.0.provider.edl_id', $this->provider->edl_id)
            ->assertJsonStructure(['data' => ['*' => ['match' => ['score', 'criteria']]]]);
    }

    public function test_milestones_must_add_up_to_the_price(): void
    {
        $mission = $this->publishedMission();
        Sanctum::actingAs($this->provider);

        $this->postJson("/api/v1/missions/{$mission->public_id}/quotes", [
            'amount' => 500, 'currency' => 'USD', 'delivery_days' => 10,
            'message' => str_repeat('Proposition détaillée avec matériel. ', 2),
            'milestones' => [['title' => 'Première étape', 'amount' => 100, 'due_in_days' => 4], ['title' => 'Deuxième étape', 'amount' => 100, 'due_in_days' => 12]],
        ])->assertUnprocessable()->assertJsonValidationErrors(['milestones.1.due_in_days']);

        $this->postJson("/api/v1/missions/{$mission->public_id}/quotes", [
            'amount' => 500, 'currency' => 'USD', 'delivery_days' => 10,
            'message' => str_repeat('Proposition détaillée avec matériel. ', 2),
            'milestones' => [['title' => 'Première étape', 'amount' => 100, 'due_in_days' => 4]],
        ])->assertUnprocessable()->assertJsonValidationErrors('milestones');
    }

    public function test_a_client_without_provider_profile_cannot_quote(): void
    {
        $mission = $this->publishedMission();
        Sanctum::actingAs(User::factory()->create());

        $this->postJson("/api/v1/missions/{$mission->public_id}/quotes", ['amount' => 100, 'currency' => 'USD', 'delivery_days' => 5, 'message' => str_repeat('Proposition détaillée. ', 3)])
            ->assertForbidden()->assertJsonPath('code', 'not_a_provider');
    }

    public function test_accepting_a_quote_creates_a_contract_signed_by_both_parties(): void
    {
        $mission = $this->publishedMission();
        $quote = $this->quote($mission);
        $rival = $this->makeProvider('Aline', 'Tshala');
        $other = $this->quote($mission, $rival, ['amount' => 450, 'milestones' => []]);

        Sanctum::actingAs($this->client);
        $this->postJson("/api/v1/quotes/{$quote->public_id}/accept")->assertUnprocessable()->assertJsonValidationErrors('accept_terms');
        $response = $this->postJson("/api/v1/quotes/{$quote->public_id}/accept", ['accept_terms' => true])->assertCreated()
            ->assertJsonPath('data.status', 'pending_signature')
            ->assertJsonCount(2, 'data.milestones');

        $contract = Contract::where('public_id', $response->json('data.id'))->firstOrFail();
        $this->assertMatchesRegularExpression('/^CTR-/', $contract->reference);
        $this->assertSame(hash('sha256', $contract->load('milestones')->termsText()), $contract->terms_hash);
        $this->assertSame('awarded', $mission->fresh()->status->value);
        // Avant la signature du prestataire, les coordonnées ne sont pas partagées.
        $this->assertNull($response->json('data.provider.phone'));
        $this->assertNull($response->json('data.mission.address'));

        Sanctum::actingAs($this->provider);
        $this->postJson("/api/v1/contracts/{$contract->public_id}/sign", ['accept_terms' => true, 'terms_hash' => str_repeat('0', 64)])->assertStatus(409);
        $signed = $this->postJson("/api/v1/contracts/{$contract->public_id}/sign", ['accept_terms' => true, 'terms_hash' => $contract->terms_hash])->assertOk()
            ->assertJsonPath('data.status', 'active');
        $this->assertSame('12, avenue des Huileries', $signed->json('data.mission.address'));
        $this->assertSame($this->client->email, $signed->json('data.client.email'));

        // Le devis concurrent est écarté et son auteur prévenu.
        $this->assertSame('rejected', $other->fresh()->status->value);
        Notification::assertSentTo($rival, ServiceNotification::class, fn ($n) => $n->event === ServiceNotification::QUOTE_REJECTED);
        Notification::assertSentTo($this->client, ServiceNotification::class, fn ($n) => $n->event === ServiceNotification::CONTRACT_SIGNED);
    }

    public function test_the_provider_may_decline_and_the_mission_reopens(): void
    {
        $mission = $this->publishedMission();
        $quote = $this->quote($mission);
        Sanctum::actingAs($this->client);
        $id = $this->postJson("/api/v1/quotes/{$quote->public_id}/accept", ['accept_terms' => true])->json('data.id');

        Sanctum::actingAs($this->provider);
        $this->postJson("/api/v1/contracts/{$id}/release", ['reason' => 'Je ne suis plus disponible ces dates-là.'])->assertOk()->assertJsonPath('data.status', 'cancelled');

        $this->assertSame('open', $mission->fresh()->status->value);
        $this->assertSame('declined', $quote->fresh()->status->value);
        Notification::assertSentTo($this->client, ServiceNotification::class, fn ($n) => $n->event === ServiceNotification::CONTRACT_DECLINED);
    }

    public function test_only_the_parties_see_a_contract(): void
    {
        $contract = $this->activeContract();

        Sanctum::actingAs(User::factory()->create());
        $this->getJson("/api/v1/contracts/{$contract->public_id}")->assertNotFound();
        $this->getJson("/api/v1/contracts/{$contract->public_id}/messages")->assertNotFound();

        Sanctum::actingAs($this->client);
        $this->getJson('/api/v1/me/contracts?role=client')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.role', 'client');
        Sanctum::actingAs($this->provider);
        $this->getJson('/api/v1/me/contracts?role=provider')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.role', 'provider');
        $this->getJson('/api/v1/me/quotes')->assertOk()->assertJsonPath('data.0.status', 'accepted')->assertJsonPath('data.0.contract_id', $contract->public_id);
    }

    public function test_messages_are_exchanged_and_contract_events_are_logged(): void
    {
        $contract = $this->activeContract();

        Sanctum::actingAs($this->client);
        $this->postJson("/api/v1/contracts/{$contract->public_id}/messages", ['body' => 'Bonjour, le gardien vous ouvrira à 8 h.'])->assertCreated()->assertJsonPath('data.mine', true);
        Notification::assertSentTo($this->provider, ServiceNotification::class, fn ($n) => $n->event === ServiceNotification::MESSAGE);

        Sanctum::actingAs($this->provider);
        $messages = $this->getJson("/api/v1/contracts/{$contract->public_id}/messages")->assertOk()->json('data');
        $this->assertTrue(collect($messages)->contains(fn ($m) => $m['system'] && str_contains($m['body'], 'signé')));
        $this->assertTrue(collect($messages)->contains(fn ($m) => ! $m['mine'] && str_contains($m['body'], 'gardien')));
    }
}
