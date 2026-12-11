<?php

namespace App\Services\Marketplace;

use App\Enums\ContractStatus;
use App\Enums\DisputeOutcome;
use App\Enums\DisputeStatus;
use App\Enums\MissionStatus;
use App\Exceptions\ApiException;
use App\Models\Contract;
use App\Models\ContractMilestone;
use App\Models\Dispute;
use App\Models\DisputeMessage;
use App\Models\User;
use App\Notifications\ServiceNotification;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Litiges (cahier §C.6, §L.5) : ouverture motivée avec preuves, travaux suspendus, médiation de
 * l'équipe EDL, décision écrite et journalisée. La décision est une recommandation : la plateforme
 * ne déplace pas d'argent et n'empêche pas le recours aux juridictions.
 */
class DisputeService
{
    /** Délai pour contester après la fin ou l'annulation d'un contrat. */
    public const DAYS_AFTER_END = 30;

    public const CONTRACT_ACTIONS = ['resume', 'complete', 'cancel'];

    public function __construct(private readonly AuditLogger $audit, private readonly ContractService $contracts) {}

    public function open(Contract $contract, User $by, array $data, ?ContractMilestone $milestone, ?UploadedFile $evidence): Dispute
    {
        $dispute = DB::transaction(function () use ($contract, $by, $data, $milestone, $evidence) {
            $contract = Contract::whereKey($contract->id)->lockForUpdate()->firstOrFail();

            if ($contract->disputes()->whereIn('status', ['open', 'mediation'])->exists()) {
                throw new ApiException('Un litige est déjà en cours sur ce contrat.', 'dispute_open', 409);
            }

            $ended = $contract->completed_at ?? $contract->cancelled_at;
            $allowed = $contract->status === ContractStatus::Active
                || (in_array($contract->status, [ContractStatus::Completed, ContractStatus::Cancelled], true)
                    && $contract->started_at !== null && $ended?->gte(now()->subDays(self::DAYS_AFTER_END)));

            if (! $allowed) {
                throw new ApiException('Un litige s’ouvre sur un contrat en cours, ou dans les 30 jours après sa fin.', 'invalid_status', 422);
            }

            $dispute = new Dispute($data);
            $dispute->forceFill([
                'contract_id' => $contract->id,
                'milestone_id' => $milestone?->id,
                'opened_by' => $by->id,
                'previous_contract_status' => $contract->status->value,
            ])->save();

            $this->addMessage($dispute, $by, 'Litige ouvert. '.$data['description'], $evidence);
            $contract->forceFill(['status' => ContractStatus::Disputed])->save();
            $this->contracts->event($contract, $by->full_name.' a ouvert un litige ('.$dispute->reason->label().'). Les travaux sont suspendus pendant la médiation.');
            $this->audit->log('dispute.opened', $dispute, $by, newValues: ['reason' => $dispute->reason->value]);

            return $dispute;
        });

        $contract->refresh();
        $this->contracts->otherParty($contract, $by)?->notify(new ServiceNotification(ServiceNotification::DISPUTE_OPENED, $dispute, $dispute->reason->label()));

        return $dispute;
    }

    public function message(Dispute $dispute, User $author, string $body, ?UploadedFile $file, bool $asMediator): DisputeMessage
    {
        if (! $dispute->isOpen()) {
            throw new ApiException('Ce litige est clos.', 'closed', 422);
        }

        $message = $this->addMessage($dispute, $author, $body, $file, $asMediator);

        $contract = $dispute->contract;
        $recipients = $asMediator ? [$contract->client, $contract->provider] : [$this->contracts->otherParty($contract, $author)];
        foreach (array_filter($recipients) as $recipient) {
            $recipient->notify(new ServiceNotification(ServiceNotification::DISPUTE_MESSAGE, $dispute));
        }

        return $message;
    }

    /** La personne qui a ouvert le litige le retire : le contrat reprend où il en était. */
    public function withdraw(Dispute $dispute, User $by): Dispute
    {
        if (! $dispute->isOpen() || (int) $dispute->opened_by !== (int) $by->id) {
            throw new ApiException('Seule la personne qui a ouvert ce litige peut le retirer, tant qu’il est en cours.', 'forbidden', 403);
        }

        DB::transaction(function () use ($dispute, $by) {
            $dispute->forceFill(['status' => DisputeStatus::Withdrawn, 'resolved_at' => now()])->save();
            $this->restoreContract($dispute);
            $this->addMessage($dispute, $by, 'Litige retiré.');
            $this->audit->log('dispute.withdrawn', $dispute, $by);
        });

        $this->contracts->otherParty($dispute->contract, $by)?->notify(new ServiceNotification(ServiceNotification::DISPUTE_WITHDRAWN, $dispute));

        return $dispute;
    }

    /** Un membre de l'équipe prend le litige en médiation. */
    public function take(Dispute $dispute, User $mediator): Dispute
    {
        if (! $dispute->isOpen()) {
            throw new ApiException('Ce litige est clos.', 'closed', 422);
        }

        $dispute->forceFill(['status' => DisputeStatus::Mediation, 'mediator_id' => $mediator->id, 'mediation_started_at' => $dispute->mediation_started_at ?? now()])->save();
        $this->addMessage($dispute, $mediator, 'L’équipe EDL a pris ce litige en médiation. Exposez vos éléments et vos preuves ici ; chacun voit les messages de l’autre.', null, true);
        $this->audit->log('dispute.mediation_started', $dispute, $mediator);

        return $dispute;
    }

    /** Décision écrite de la médiation et suite donnée au contrat. */
    public function resolve(Dispute $dispute, User $mediator, DisputeOutcome $outcome, string $resolution, string $action): Dispute
    {
        if (! $dispute->isOpen()) {
            throw new ApiException('Ce litige est clos.', 'closed', 422);
        }

        DB::transaction(function () use ($dispute, $mediator, $outcome, $resolution, $action) {
            $dispute->forceFill([
                'status' => DisputeStatus::Resolved,
                'outcome' => $outcome,
                'resolution' => $resolution,
                'contract_action' => $action,
                'mediator_id' => $dispute->mediator_id ?? $mediator->id,
                'resolved_at' => now(),
            ])->save();

            $contract = $dispute->contract;
            match ($action) {
                'complete' => $this->finish($contract),
                'cancel' => $this->cancelContract($contract, $resolution),
                default => $this->restoreContract($dispute),
            };

            $this->addMessage($dispute, $mediator, 'Décision de la médiation ('.$outcome->label().') : '.$resolution, null, true);
            $this->contracts->event($contract, 'Litige tranché par la médiation : '.$outcome->label().'.');
            $this->audit->log('dispute.resolved', $dispute, $mediator, newValues: ['outcome' => $outcome->value, 'action' => $action, 'resolution' => $resolution]);
        });

        $contract = $dispute->contract->refresh();
        foreach ([$contract->client, $contract->provider] as $party) {
            $party?->notify(new ServiceNotification(ServiceNotification::DISPUTE_RESOLVED, $dispute, $outcome->label()));
        }
        $contract->provider->providerProfile?->refreshReputation();

        return $dispute;
    }

    private function restoreContract(Dispute $dispute): void
    {
        $contract = $dispute->contract;
        $previous = ContractStatus::tryFrom((string) $dispute->previous_contract_status) ?? ContractStatus::Active;
        $contract->forceFill(['status' => $previous])->save();
    }

    private function finish(Contract $contract): void
    {
        $contract->forceFill(['status' => ContractStatus::Completed, 'completed_at' => $contract->completed_at ?? now()])->save();
        $contract->mission->forceFill(['status' => MissionStatus::Completed, 'completed_at' => $contract->mission->completed_at ?? now()])->save();
    }

    private function cancelContract(Contract $contract, string $reason): void
    {
        $contract->forceFill(['status' => ContractStatus::Cancelled, 'cancelled_at' => $contract->cancelled_at ?? now(), 'cancel_reason' => $contract->cancel_reason ?? 'Décision de la médiation : '.Str::limit($reason, 900)])->save();
        if ($contract->mission->status !== MissionStatus::Completed) {
            $contract->mission->forceFill(['status' => MissionStatus::Cancelled, 'cancelled_at' => $contract->mission->cancelled_at ?? now()])->save();
        }
    }

    private function addMessage(Dispute $dispute, User $author, string $body, ?UploadedFile $file = null, bool $asMediator = false): DisputeMessage
    {
        $message = new DisputeMessage(['user_id' => $author->id, 'is_mediator' => $asMediator, 'body' => trim($body) ?: 'Pièce jointe']);
        if ($file !== null) {
            $message->file_path = $file->storeAs('disputes/'.$dispute->public_id, Str::random(40).'.'.$file->extension(), 'local');
            $message->file_name = Str::limit($file->getClientOriginalName(), 190, '');
        }
        $dispute->messages()->save($message);

        return $message;
    }
}
