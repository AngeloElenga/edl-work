<?php

namespace App\Services\Marketplace;

use App\Enums\ContractStatus;
use App\Enums\MilestoneStatus;
use App\Enums\MissionStatus;
use App\Enums\QuoteStatus;
use App\Exceptions\ApiException;
use App\Models\Contract;
use App\Models\ContractMessage;
use App\Models\Mission;
use App\Models\MissionCheckIn;
use App\Models\Quote;
use App\Models\User;
use App\Notifications\ServiceNotification;
use App\Services\Audit\AuditLogger;
use App\Services\Matching\MatchingService;
use App\Support\SignedToken;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Contrat numérique (cahier §C.4) : créé quand le client accepte un devis (sa signature),
 * actif quand le prestataire signe à son tour. Contenu figé et empreinte SHA-256 du texte signé.
 */
class ContractService
{
    public const QR_TTL_SECONDS = 120;

    public const PAYMENT_TERMS = 'Règlement direct entre les parties, jalon par jalon après validation, par le moyen convenu (Mobile Money, virement ou espèces contre reçu). Le client déclare chaque règlement dans EDL et le prestataire en confirme la réception. EDL n’encaisse ni ne conserve aucune somme.';

    public const ACCEPTANCE_TERMS = 'Chaque jalon est livré dans EDL (message, fichiers ou liens). Le client le valide ou demande des corrections motivées ; sans réponse sous 7 jours, un rappel lui est envoyé. La validation du dernier jalon vaut réception de la mission.';

    public const CANCELLATION_TERMS = 'Avant la signature du prestataire, le client peut retirer son acceptation. Une fois le contrat en cours, chaque partie peut l’annuler en indiquant le motif ; les jalons déjà validés restent dus. En cas de désaccord sur les sommes dues, un litige peut être ouvert dans les 30 jours.';

    public const DISPUTE_TERMS = 'Chaque partie peut ouvrir un litige motivé, preuves à l’appui. Livraisons et validations sont suspendues pendant la médiation de l’équipe EDL, qui rend une décision écrite. Cette décision est une recommandation : elle n’empêche pas le recours aux juridictions compétentes de la République démocratique du Congo.';

    public function __construct(private readonly AuditLogger $audit, private readonly MatchingService $geo) {}

    /** Le client accepte un devis : il signe le contrat, le prestataire est invité à signer. */
    public function accept(Quote $quote, User $by, string $ip): Contract
    {
        $contract = DB::transaction(function () use ($quote, $by, $ip) {
            $mission = Mission::whereKey($quote->mission_id)->lockForUpdate()->firstOrFail();
            $quote = Quote::whereKey($quote->id)->lockForUpdate()->firstOrFail();

            if (! in_array($mission->status, [MissionStatus::Open, MissionStatus::Closed], true)) {
                throw new ApiException('Cette mission a déjà un prestataire ou n’est plus active.', 'invalid_status', 422);
            }

            if (! $quote->isOpen()) {
                throw new ApiException('Ce devis n’est plus en lice.', 'invalid_status', 422);
            }

            if ($quote->isExpired()) {
                throw new ApiException('Ce devis a expiré : demandez au prestataire de le mettre à jour.', 'quote_expired', 422);
            }

            if (! $quote->provider?->isActive()) {
                throw new ApiException('Ce prestataire n’est plus actif sur la plateforme.', 'provider_inactive', 422);
            }

            $starts = $quote->starts_on ?? $mission->starts_on ?? now()->startOfDay();
            $starts = $starts->isPast() ? now()->startOfDay() : $starts;

            $contract = new Contract;
            $contract->forceFill([
                'mission_id' => $mission->id,
                'quote_id' => $quote->id,
                'client_id' => $mission->client_id,
                'provider_id' => $quote->provider_id,
                'organization_id' => $mission->organization_id,
                'title' => $mission->title,
                'scope' => Str::limit(trim($mission->description)."\n\nDémarche du prestataire :\n".trim($quote->message), 20000, ''),
                'amount' => $quote->amount,
                'currency' => $quote->currency,
                'starts_on' => $starts,
                'due_on' => $starts->copy()->addDays($quote->delivery_days),
                'payment_terms' => self::PAYMENT_TERMS.($quote->conditions ? "\nConditions du prestataire : ".trim($quote->conditions) : ''),
                'acceptance_terms' => self::ACCEPTANCE_TERMS,
                'warranty_terms' => $quote->warranty,
                'cancellation_terms' => self::CANCELLATION_TERMS,
                'dispute_terms' => self::DISPUTE_TERMS,
                'terms_hash' => '',
                'client_signed_at' => now(),
                'client_signed_ip' => $ip,
                'client_signed_by' => $by->id,
            ])->save();

            foreach (array_values($quote->milestones) as $index => $item) {
                $contract->milestones()->create([
                    'position' => $index + 1,
                    'title' => $item['title'],
                    'description' => $item['description'] ?? null,
                    'amount' => (int) $item['amount'],
                    'due_on' => $starts->copy()->addDays((int) ($item['due_in_days'] ?? $quote->delivery_days)),
                ]);
            }

            $contract->load('milestones');
            $contract->forceFill(['terms_hash' => hash('sha256', $contract->termsText())])->save();

            $quote->forceFill(['status' => QuoteStatus::Accepted, 'decided_at' => now()])->save();
            $mission->forceFill(['status' => MissionStatus::Awarded, 'awarded_at' => now()])->save();

            $this->event($contract, $by->full_name.' a accepté le devis et signé le contrat.');
            $this->audit->log('contract.client_signed', $contract, $by, newValues: ['hash' => $contract->terms_hash]);

            return $contract;
        });

        $quote->provider->notify(new ServiceNotification(ServiceNotification::QUOTE_ACCEPTED, $quote->setRelation('contract', $contract)));

        return $contract;
    }

    /** Le prestataire signe : le contrat démarre, les autres devis sont écartés. */
    public function sign(Contract $contract, User $provider, string $ip, string $hash): Contract
    {
        DB::transaction(function () use ($contract, $provider, $ip, $hash) {
            $contract = Contract::whereKey($contract->id)->lockForUpdate()->firstOrFail();

            if ($contract->status !== ContractStatus::PendingSignature) {
                throw new ApiException('Ce contrat n’attend plus de signature.', 'invalid_status', 422);
            }

            if (! hash_equals($contract->terms_hash, $hash)) {
                throw new ApiException('Le contrat a changé depuis votre lecture : rechargez la page et relisez-le.', 'terms_changed', 409);
            }

            $contract->forceFill(['status' => ContractStatus::Active, 'provider_signed_at' => now(), 'provider_signed_ip' => $ip, 'started_at' => now()])->save();

            $contract->mission->quotes()->where('status', QuoteStatus::Submitted->value)->with('provider')->get()->each(function (Quote $other) {
                $other->forceFill(['status' => QuoteStatus::Rejected, 'decided_at' => now(), 'decision_reason' => 'Un autre prestataire a été retenu.'])->save();
                $other->provider?->notify(new ServiceNotification(ServiceNotification::QUOTE_REJECTED, $other, 'un autre prestataire a été retenu'));
            });

            $this->event($contract, $provider->full_name.' a signé le contrat. Les travaux peuvent commencer.');
            $this->audit->log('contract.provider_signed', $contract, $provider, newValues: ['hash' => $contract->terms_hash]);
        });

        $contract->refresh();
        $contract->client->notify(new ServiceNotification(ServiceNotification::CONTRACT_SIGNED, $contract));

        return $contract;
    }

    /**
     * Avant la signature du prestataire : il refuse, ou le client retire son acceptation.
     * La mission redevient ouverte aux devis.
     */
    public function release(Contract $contract, User $by, ?string $reason): Contract
    {
        $byProvider = $contract->isProvider($by);

        DB::transaction(function () use ($contract, $by, $reason, $byProvider) {
            $contract = Contract::whereKey($contract->id)->lockForUpdate()->firstOrFail();

            if ($contract->status !== ContractStatus::PendingSignature) {
                throw new ApiException('Ce contrat n’attend plus de signature.', 'invalid_status', 422);
            }

            $contract->forceFill(['status' => ContractStatus::Cancelled, 'cancelled_at' => now(), 'cancelled_by' => $by->id, 'cancel_reason' => $reason])->save();
            $contract->quote->forceFill(['status' => $byProvider ? QuoteStatus::Declined : QuoteStatus::Submitted, 'decided_at' => $byProvider ? now() : null])->save();
            $contract->mission->forceFill(['status' => MissionStatus::Open, 'awarded_at' => null])->save();

            $this->event($contract, $byProvider ? $by->full_name.' n’a pas signé le contrat.' : $by->full_name.' a retiré son acceptation.');
            $this->audit->log($byProvider ? 'contract.declined' : 'contract.withdrawn', $contract, $by, newValues: ['reason' => $reason]);
        });

        $contract->refresh();
        if ($byProvider) {
            $contract->client->notify(new ServiceNotification(ServiceNotification::CONTRACT_DECLINED, $contract->mission, $reason));
        } else {
            $contract->provider->notify(new ServiceNotification(ServiceNotification::CONTRACT_CANCELLED, $contract, $reason ?? 'le client a retiré son acceptation'));
        }

        return $contract;
    }

    /** Annulation d'un contrat en cours, par l'une des parties, avec motif. */
    public function cancel(Contract $contract, User $by, string $reason): Contract
    {
        DB::transaction(function () use ($contract, $by, $reason) {
            $contract = Contract::whereKey($contract->id)->lockForUpdate()->firstOrFail();

            if ($contract->status !== ContractStatus::Active) {
                throw new ApiException($contract->status === ContractStatus::Disputed
                    ? 'Un litige est en cours : la médiation décide de la suite du contrat.'
                    : 'Seul un contrat en cours peut être annulé.', 'invalid_status', 422);
            }

            $contract->forceFill(['status' => ContractStatus::Cancelled, 'cancelled_at' => now(), 'cancelled_by' => $by->id, 'cancel_reason' => $reason])->save();
            $contract->mission->forceFill(['status' => MissionStatus::Cancelled, 'cancelled_at' => now(), 'cancel_reason' => 'Contrat annulé : '.$reason])->save();

            $this->event($contract, $by->full_name.' a annulé le contrat : '.$reason);
            $this->audit->log('contract.cancelled', $contract, $by, newValues: ['reason' => $reason]);
        });

        $contract->refresh();
        $this->otherParty($contract, $by)?->notify(new ServiceNotification(ServiceNotification::CONTRACT_CANCELLED, $contract, $reason));
        $contract->provider->providerProfile?->refreshReputation();

        return $contract;
    }

    /** Tous les jalons validés : le contrat et la mission sont terminés. */
    public function completeIfDone(Contract $contract): void
    {
        $contract->load('milestones');

        if ($contract->status !== ContractStatus::Active || $contract->milestones->contains(fn ($m) => $m->status !== MilestoneStatus::Approved)) {
            return;
        }

        $this->complete($contract);
    }

    public function complete(Contract $contract): void
    {
        $contract->forceFill(['status' => ContractStatus::Completed, 'completed_at' => now()])->save();
        $contract->mission->forceFill(['status' => MissionStatus::Completed, 'completed_at' => now()])->save();
        $this->event($contract, 'Tous les jalons sont validés : le contrat est terminé.');
        $contract->provider->providerProfile?->refreshReputation();

        foreach ([$contract->client, $contract->provider] as $party) {
            $party?->notify(new ServiceNotification(ServiceNotification::CONTRACT_COMPLETED, $contract));
        }
    }

    public function message(Contract $contract, User $author, ?string $body, ?UploadedFile $file): ContractMessage
    {
        if ($contract->status === ContractStatus::Cancelled && $contract->cancelled_at?->lt(now()->subDays(30))) {
            throw new ApiException('Ce contrat est annulé depuis plus de 30 jours : la messagerie est fermée.', 'closed', 422);
        }

        $message = new ContractMessage(['user_id' => $author->id, 'body' => trim((string) $body) ?: 'Fichier joint']);
        if ($file !== null) {
            $message->file_path = $file->storeAs('contracts/'.$contract->public_id.'/messages', Str::random(40).'.'.$file->extension(), 'local');
            $message->file_name = Str::limit($file->getClientOriginalName(), 190, '');
        }
        $contract->messages()->save($message);

        $this->otherParty($contract, $author)?->notify(new ServiceNotification(ServiceNotification::MESSAGE, $contract, $author->full_name));

        return $message;
    }

    /** Événement du contrat, écrit dans la messagerie par la plateforme. */
    public function event(Contract $contract, string $text): void
    {
        $contract->messages()->create(['user_id' => null, 'body' => $text]);
    }

    /** QR affiché par le client sur le lieu de la mission : le prestataire le scanne en arrivant. */
    public function checkInToken(Contract $contract): array
    {
        $this->ensureOnSite($contract);

        return [
            'token' => SignedToken::make(['t' => 'mission_check_in', 'c' => $contract->public_id], self::QR_TTL_SECONDS),
            'expires_in' => self::QR_TTL_SECONDS,
        ];
    }

    public function checkIn(string $token, User $provider, ?float $latitude, ?float $longitude): MissionCheckIn
    {
        $payload = SignedToken::read($token);
        if ($payload === null || ($payload['t'] ?? null) !== 'mission_check_in') {
            throw new ApiException('QR code invalide ou expiré. Demandez au client de l’actualiser.', 'qr_invalid', 422);
        }

        $contract = Contract::where('public_id', $payload['c'] ?? '')->with('mission')->first();
        if ($contract === null || ! $contract->isProvider($provider)) {
            throw new ApiException('Ce QR code ne correspond pas à l’un de vos contrats.', 'forbidden', 403);
        }

        $this->ensureOnSite($contract);

        $recent = $contract->checkIns()->where('checked_in_at', '>=', now()->subMinutes(30))->first();
        if ($recent !== null) {
            throw new ApiException('Votre arrivée est déjà enregistrée à '.$recent->checked_in_at->timezone('Africa/Kinshasa')->format('H\hi').'.', 'already_checked_in', 409);
        }

        $mission = $contract->mission;
        $distance = $latitude !== null && $longitude !== null && $mission->latitude !== null && $mission->longitude !== null
            ? (int) round($this->geo->kilometres($latitude, $longitude, (float) $mission->latitude, (float) $mission->longitude) * 1000)
            : null;

        $checkIn = new MissionCheckIn;
        $checkIn->forceFill([
            'contract_id' => $contract->id,
            'provider_id' => $provider->id,
            'checked_in_at' => now(),
            'latitude' => $latitude !== null ? round($latitude, 5) : null,
            'longitude' => $longitude !== null ? round($longitude, 5) : null,
            'distance_m' => $distance,
        ])->save();

        $this->event($contract, 'Arrivée de '.$provider->full_name.' enregistrée par QR'.($distance !== null ? ' (à environ '.$distance.' m du lieu indiqué)' : '').'.');
        $contract->client->notify(new ServiceNotification(ServiceNotification::PROVIDER_ARRIVED, $contract));

        return $checkIn;
    }

    public function otherParty(Contract $contract, User $user): ?User
    {
        return $contract->isProvider($user) ? $contract->client : $contract->provider;
    }

    private function ensureOnSite(Contract $contract): void
    {
        if ($contract->status !== ContractStatus::Active) {
            throw new ApiException('Le pointage se fait pendant un contrat en cours.', 'invalid_status', 422);
        }

        if ($contract->mission->workplace->value === 'remote') {
            throw new ApiException('Cette mission se réalise à distance : pas de pointage sur place.', 'remote_mission', 422);
        }
    }
}
