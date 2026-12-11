<?php

namespace App\Services\Marketplace;

use App\Enums\ContractStatus;
use App\Enums\MilestonePaymentStatus;
use App\Enums\MilestoneStatus;
use App\Exceptions\ApiException;
use App\Models\ContractMilestone;
use App\Models\Deliverable;
use App\Models\User;
use App\Notifications\ServiceNotification;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Réalisation (cahier §C.5–C.6) : le prestataire livre chaque jalon, le client valide ou demande
 * des corrections motivées. Règlements déclarés par le client et confirmés par le prestataire.
 */
class DeliveryService
{
    public const MAX_FILES = 10;

    public function __construct(private readonly AuditLogger $audit, private readonly ContractService $contracts) {}

    public function start(ContractMilestone $milestone, User $provider): ContractMilestone
    {
        $this->ensureWorking($milestone);

        if ($milestone->status !== MilestoneStatus::Pending) {
            throw new ApiException('Ce jalon est déjà commencé.', 'invalid_status', 422);
        }

        $milestone->forceFill(['status' => MilestoneStatus::InProgress, 'started_at' => now()])->save();
        $this->contracts->event($milestone->contract, $provider->full_name.' a commencé le jalon « '.$milestone->title.' ».');

        return $milestone;
    }

    /**
     * @param  list<UploadedFile>  $files
     * @param  list<string>  $links
     */
    public function deliver(ContractMilestone $milestone, User $provider, string $message, array $files, array $links): Deliverable
    {
        $this->ensureWorking($milestone);

        if (! in_array($milestone->status, [MilestoneStatus::Pending, MilestoneStatus::InProgress, MilestoneStatus::RevisionRequested], true)) {
            throw new ApiException($milestone->status === MilestoneStatus::Submitted ? 'Une livraison attend déjà la décision du client.' : 'Ce jalon est déjà validé.', 'invalid_status', 422);
        }

        if ($files === [] && $links === [] && mb_strlen(trim($message)) < 20) {
            throw new ApiException('Décrivez ce qui est livré, ou joignez des fichiers ou des liens.', 'validation_failed', 422, ['message' => ['Décrivez ce qui est livré (20 caractères au moins), ou joignez des fichiers ou des liens.']]);
        }

        $deliverable = DB::transaction(function () use ($milestone, $provider, $message, $files, $links) {
            $deliverable = $milestone->deliverables()->make(['message' => trim($message), 'links' => $links ?: null]);
            $deliverable->submitted_by = $provider->id;
            $deliverable->save();

            foreach ($files as $file) {
                $deliverable->files()->create([
                    'path' => $file->storeAs('contracts/'.$milestone->contract->public_id.'/deliverables', Str::random(40).'.'.$file->extension(), 'local'),
                    'name' => Str::limit($file->getClientOriginalName(), 190, ''),
                    'size' => (int) $file->getSize(),
                ]);
            }

            $milestone->forceFill(['status' => MilestoneStatus::Submitted, 'submitted_at' => now(), 'started_at' => $milestone->started_at ?? now(), 'reminded_at' => null])->save();
            $this->contracts->event($milestone->contract, $provider->full_name.' a livré le jalon « '.$milestone->title.' ».');

            return $deliverable;
        });

        $milestone->contract->client->notify(new ServiceNotification(ServiceNotification::DELIVERED, $milestone));

        return $deliverable;
    }

    public function approve(ContractMilestone $milestone, User $by, ?string $note): ContractMilestone
    {
        $this->ensureWorking($milestone);
        $deliverable = $this->pendingDeliverable($milestone);

        DB::transaction(function () use ($milestone, $by, $note, $deliverable) {
            $deliverable->forceFill(['status' => 'approved', 'review_note' => $note, 'reviewed_by' => $by->id, 'reviewed_at' => now()])->save();
            $milestone->forceFill(['status' => MilestoneStatus::Approved, 'approved_at' => now()])->save();
            $this->contracts->event($milestone->contract, $by->full_name.' a validé le jalon « '.$milestone->title.' ».');
            $this->audit->log('milestone.approved', $milestone, $by);
        });

        $milestone->contract->provider->notify(new ServiceNotification(ServiceNotification::MILESTONE_APPROVED, $milestone));
        $this->contracts->completeIfDone($milestone->contract);

        return $milestone;
    }

    /** Refus motivé (cahier §C.6) : le motif est obligatoire et visible du prestataire. */
    public function requestRevision(ContractMilestone $milestone, User $by, string $reason): ContractMilestone
    {
        $this->ensureWorking($milestone);
        $deliverable = $this->pendingDeliverable($milestone);

        DB::transaction(function () use ($milestone, $by, $reason, $deliverable) {
            $deliverable->forceFill(['status' => 'revision_requested', 'review_note' => $reason, 'reviewed_by' => $by->id, 'reviewed_at' => now()])->save();
            $milestone->forceFill(['status' => MilestoneStatus::RevisionRequested, 'revision_count' => $milestone->revision_count + 1])->save();
            $this->contracts->event($milestone->contract, $by->full_name.' demande des corrections sur « '.$milestone->title.' » : '.$reason);
        });

        $milestone->contract->provider->notify(new ServiceNotification(ServiceNotification::REVISION_REQUESTED, $milestone, $reason));

        return $milestone;
    }

    public function declarePayment(ContractMilestone $milestone, User $by, string $method, ?string $reference): ContractMilestone
    {
        $contract = $milestone->contract;
        if (in_array($contract->status, [ContractStatus::PendingSignature], true)) {
            throw new ApiException('Le contrat n’est pas encore signé.', 'invalid_status', 422);
        }

        if ($milestone->payment_status === MilestonePaymentStatus::Confirmed) {
            throw new ApiException('Le prestataire a déjà confirmé ce règlement.', 'invalid_status', 422);
        }

        $milestone->forceFill([
            'payment_status' => MilestonePaymentStatus::Declared,
            'payment_method' => $method,
            'payment_reference' => $reference,
            'payment_declared_at' => now(),
        ])->save();

        $this->contracts->event($contract, $by->full_name.' déclare avoir réglé « '.$milestone->title.' » ('.number_format($milestone->amount, 0, ',', ' ').' '.$contract->currency->value.').');
        $this->audit->log('milestone.payment_declared', $milestone, $by, newValues: ['method' => $method, 'reference' => $reference]);
        $contract->provider->notify(new ServiceNotification(ServiceNotification::PAYMENT_DECLARED, $milestone));

        return $milestone;
    }

    public function confirmPayment(ContractMilestone $milestone, User $provider): ContractMilestone
    {
        if ($milestone->payment_status !== MilestonePaymentStatus::Declared) {
            throw new ApiException('Le client n’a pas encore déclaré ce règlement.', 'invalid_status', 422);
        }

        $milestone->forceFill(['payment_status' => MilestonePaymentStatus::Confirmed, 'payment_confirmed_at' => now()])->save();
        $this->contracts->event($milestone->contract, $provider->full_name.' confirme avoir reçu le règlement de « '.$milestone->title.' ».');
        $this->audit->log('milestone.payment_confirmed', $milestone, $provider);
        $milestone->contract->client->notify(new ServiceNotification(ServiceNotification::PAYMENT_CONFIRMED, $milestone));

        return $milestone;
    }

    private function ensureWorking(ContractMilestone $milestone): void
    {
        $status = $milestone->contract->status;

        if ($status === ContractStatus::Disputed) {
            throw new ApiException('Un litige est en cours : livraisons et validations sont suspendues pendant la médiation.', 'disputed', 422);
        }

        if ($status !== ContractStatus::Active) {
            throw new ApiException('Le contrat n’est pas en cours.', 'invalid_status', 422);
        }
    }

    private function pendingDeliverable(ContractMilestone $milestone): Deliverable
    {
        if ($milestone->status !== MilestoneStatus::Submitted) {
            throw new ApiException('Aucune livraison n’attend votre décision sur ce jalon.', 'invalid_status', 422);
        }

        return $milestone->deliverables()->where('status', 'submitted')->firstOrFail();
    }
}
