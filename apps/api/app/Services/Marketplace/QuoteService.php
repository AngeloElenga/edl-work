<?php

namespace App\Services\Marketplace;

use App\Enums\MissionStatus;
use App\Enums\QuoteStatus;
use App\Exceptions\ApiException;
use App\Models\Mission;
use App\Models\Quote;
use App\Models\User;
use App\Notifications\ServiceNotification;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Devis (cahier §C.3) : un par prestataire et par mission, modifiable tant qu'il n'est pas accepté.
 * Les jalons proposés totalisent exactement le prix : c'est ce qui rend les devis comparables et le contrat clair.
 */
class QuoteService
{
    public const MAX_MILESTONES = 10;

    public function __construct(private readonly AuditLogger $audit) {}

    public function submit(Mission $mission, User $provider, array $data): Quote
    {
        $this->ensureCanQuote($mission, $provider);
        $data['milestones'] = $this->milestones($data);

        $quote = DB::transaction(function () use ($mission, $provider, $data) {
            $existing = Quote::where('mission_id', $mission->id)->where('provider_id', $provider->id)->lockForUpdate()->first();

            if ($existing !== null && $existing->status !== QuoteStatus::Withdrawn) {
                throw new ApiException('Vous avez déjà envoyé un devis pour cette mission : modifiez-le.', 'already_quoted', 409);
            }

            $quote = $existing ?? new Quote;
            $quote->fill($data);
            $quote->forceFill([
                'mission_id' => $mission->id,
                'provider_id' => $provider->id,
                'status' => QuoteStatus::Submitted,
                'shortlisted' => false,
                'decision_reason' => null,
                'decided_at' => null,
            ])->save();

            return $quote;
        });

        $mission->client?->notify(new ServiceNotification(ServiceNotification::QUOTE_RECEIVED, $quote->setRelation('mission', $mission), $provider->full_name));

        return $quote;
    }

    public function update(Quote $quote, array $data): Quote
    {
        if (! $quote->isOpen()) {
            throw new ApiException('Ce devis ne se modifie plus.', 'invalid_status', 422);
        }

        if (! $quote->mission->acceptsQuotes() && $quote->mission->status !== MissionStatus::Closed) {
            throw new ApiException('La mission ne reçoit plus de devis.', 'mission_closed', 422);
        }

        // Un seul jalon : il suit le nouveau prix et le nouveau délai. Plusieurs : ils doivent être renvoyés.
        $data['milestones'] = $this->milestones([
            'amount' => $data['amount'] ?? $quote->amount,
            'delivery_days' => $data['delivery_days'] ?? $quote->delivery_days,
            'milestones' => $data['milestones'] ?? (count($quote->milestones) === 1 ? [] : $quote->milestones),
        ]);
        $quote->fill($data)->save();

        return $quote;
    }

    public function withdraw(Quote $quote, User $provider): Quote
    {
        if (! $quote->isOpen()) {
            throw new ApiException('Ce devis ne peut plus être retiré.', 'invalid_status', 422);
        }

        $quote->forceFill(['status' => QuoteStatus::Withdrawn, 'decided_at' => now()])->save();

        return $quote;
    }

    public function shortlist(Quote $quote, bool $value): Quote
    {
        if (! $quote->isOpen()) {
            throw new ApiException('Ce devis n’est plus en lice.', 'invalid_status', 422);
        }

        $quote->forceFill(['shortlisted' => $value])->save();

        return $quote;
    }

    public function reject(Quote $quote, User $by, ?string $reason): Quote
    {
        if (! $quote->isOpen()) {
            throw new ApiException('Ce devis n’est plus en lice.', 'invalid_status', 422);
        }

        $quote->forceFill(['status' => QuoteStatus::Rejected, 'decided_at' => now(), 'decision_reason' => $reason])->save();
        $quote->provider?->notify(new ServiceNotification(ServiceNotification::QUOTE_REJECTED, $quote, $reason));
        $this->audit->log('quote.rejected', $quote, $by, newValues: ['reason' => $reason]);

        return $quote;
    }

    private function ensureCanQuote(Mission $mission, User $provider): void
    {
        if (! $provider->provides()) {
            throw new ApiException('Ajoutez le profil « Prestataire » à votre compte pour proposer un devis.', 'not_a_provider', 403);
        }

        if ($provider->providerProfile === null) {
            throw new ApiException('Complétez votre profil de prestataire avant d’envoyer un devis.', 'provider_profile_missing', 422);
        }

        if ($mission->isOwnFor($provider)) {
            throw new ApiException('Vous ne pouvez pas répondre à une mission de votre propre organisation.', 'own_mission', 422);
        }

        if (! $mission->acceptsQuotes()) {
            throw new ApiException('Cette mission ne reçoit plus de devis.', 'mission_closed', 422);
        }

        if ($mission->visibility === 'invited' && ! $mission->invitations()->where('provider_id', $provider->id)->exists()) {
            throw new ApiException('Cette mission est réservée aux prestataires invités par le client.', 'not_invited', 403);
        }
    }

    /**
     * Jalons proposés : sans détail, un seul jalon « Réalisation complète ».
     *
     * @return list<array{title: string, description: ?string, amount: int, due_in_days: int}>
     */
    private function milestones(array $data): array
    {
        $amount = (int) $data['amount'];
        $days = (int) ($data['delivery_days'] ?? 1);
        $items = array_values((array) ($data['milestones'] ?? []));

        if ($items === []) {
            return [['title' => 'Réalisation complète de la mission', 'description' => null, 'amount' => $amount, 'due_in_days' => $days]];
        }

        $items = array_map(fn (array $item) => [
            'title' => trim((string) $item['title']),
            'description' => isset($item['description']) && trim((string) $item['description']) !== '' ? trim((string) $item['description']) : null,
            'amount' => (int) $item['amount'],
            'due_in_days' => (int) ($item['due_in_days'] ?? $days),
        ], $items);

        if (array_sum(array_column($items, 'amount')) !== $amount) {
            throw new ApiException('Le total des jalons doit être égal au prix du devis.', 'validation_failed', 422, [
                'milestones' => ['Le total des jalons ('.array_sum(array_column($items, 'amount')).') doit être égal au prix ('.$amount.').'],
            ]);
        }

        return $items;
    }
}
