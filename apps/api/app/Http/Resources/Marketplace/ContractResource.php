<?php

namespace App\Http\Resources\Marketplace;

use App\Enums\ContractStatus;
use App\Enums\MilestonePaymentStatus;
use App\Enums\MilestoneStatus;
use App\Models\ServiceReview;
use Illuminate\Http\Request;

/**
 * Contrat complet pour l'une des parties : conditions, signatures, jalons et livraisons, pointages, litige, avis.
 * Coordonnées et adresse précise partagées une fois le contrat signé par les deux parties.
 *
 * @mixin \App\Models\Contract
 */
class ContractResource extends ContractCardResource
{
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $client = $this->isClientSide($user);
        $signed = $this->provider_signed_at !== null && $this->status !== ContractStatus::Cancelled;
        $mission = $this->mission;
        $dispute = $this->openDispute;
        $reviews = ServiceReview::where('contract_id', $this->id)->get();
        $mine = $reviews->firstWhere('author_id', $user?->id);
        $theirs = $reviews->first(fn ($r) => (int) $r->author_id !== (int) $user?->id && $r->published_at !== null && ! $r->is_hidden);

        return [
            ...parent::toArray($request),
            'scope' => $this->scope,
            'terms' => [
                'payment' => $this->payment_terms,
                'acceptance' => $this->acceptance_terms,
                'warranty' => $this->warranty_terms,
                'cancellation' => $this->cancellation_terms,
                'dispute' => $this->dispute_terms,
                'hash' => $this->terms_hash,
            ],
            'signatures' => [
                'client_at' => $this->client_signed_at?->toIso8601String(),
                'provider_at' => $this->provider_signed_at?->toIso8601String(),
            ],
            'client' => Party::user($this->client, $signed),
            'provider' => Party::user($this->provider, $signed),
            'mission' => [
                'id' => $mission->public_id,
                'reference' => $mission->reference,
                'workplace' => $mission->workplace->value,
                'workplace_label' => $mission->workplace->label(),
                'location' => $mission->workplace->value === 'remote' ? null : $mission->locationLabel(),
                'address' => $signed ? $mission->address : null,
                'latitude' => $signed ? $mission->latitude : null,
                'longitude' => $signed ? $mission->longitude : null,
            ],
            'milestones' => $this->milestones->map(fn ($m) => [
                'id' => $m->public_id,
                'position' => $m->position,
                'title' => $m->title,
                'description' => $m->description,
                'amount' => $m->amount,
                'due_on' => $m->due_on?->toDateString(),
                'overdue' => $m->due_on !== null && $m->due_on->endOfDay()->isPast() && ! in_array($m->status, [MilestoneStatus::Submitted, MilestoneStatus::Approved], true),
                'status' => $m->status->value,
                'status_label' => $m->status->label(),
                'revision_count' => $m->revision_count,
                'submitted_at' => $m->submitted_at?->toIso8601String(),
                'approved_at' => $m->approved_at?->toIso8601String(),
                'payment' => [
                    'status' => $m->payment_status->value,
                    'status_label' => $m->payment_status->label(),
                    'method' => $m->payment_method,
                    'reference' => $m->payment_reference,
                    'declared_at' => $m->payment_declared_at?->toIso8601String(),
                    'confirmed_at' => $m->payment_confirmed_at?->toIso8601String(),
                ],
                'deliverables' => $m->deliverables->map(fn ($d) => [
                    'id' => $d->id,
                    'message' => $d->message,
                    'links' => $d->links ?? [],
                    'files' => $d->files->map(fn ($f) => ['id' => $f->id, 'name' => $f->name, 'size' => $f->size])->values(),
                    'status' => $d->status,
                    'review_note' => $d->review_note,
                    'submitted_at' => $d->created_at?->toIso8601String(),
                    'reviewed_at' => $d->reviewed_at?->toIso8601String(),
                ])->values(),
            ])->values(),
            'paid' => [
                'declared' => $this->milestones->filter(fn ($m) => $m->payment_status !== MilestonePaymentStatus::Unpaid)->sum('amount'),
                'confirmed' => $this->milestones->filter(fn ($m) => $m->payment_status === MilestonePaymentStatus::Confirmed)->sum('amount'),
            ],
            'check_ins' => $this->checkIns->take(20)->map(fn ($c) => [
                'checked_in_at' => $c->checked_in_at->toIso8601String(),
                'distance_m' => $c->distance_m,
            ])->values(),
            'dispute' => $dispute ? ['id' => $dispute->public_id, 'reference' => $dispute->reference, 'status' => $dispute->status->value, 'status_label' => $dispute->status->label()] : null,
            'disputes_count' => $this->disputes->count(),
            'cancel_reason' => $this->cancel_reason,
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'review' => [
                'mine' => $mine ? (new ReviewResource($mine))->toArray($request) : null,
                'theirs' => $theirs ? (new ReviewResource($theirs))->toArray($request) : null,
            ],
            'can' => [
                'sign' => $this->isProvider($user) && $this->status === ContractStatus::PendingSignature,
                'withdraw' => $client && $this->status === ContractStatus::PendingSignature,
                'cancel' => $this->status === ContractStatus::Active,
                'review_work' => $client && $this->status === ContractStatus::Active,
                'deliver' => $this->isProvider($user) && $this->status === ContractStatus::Active,
                'check_in_qr' => $client && $this->status === ContractStatus::Active && $mission->workplace->value !== 'remote',
                'scan' => $this->isProvider($user) && $this->status === ContractStatus::Active && $mission->workplace->value !== 'remote',
                'open_dispute' => $dispute === null && ($this->status === ContractStatus::Active
                    || (in_array($this->status, [ContractStatus::Completed, ContractStatus::Cancelled], true) && $this->started_at !== null
                        && ($this->completed_at ?? $this->cancelled_at)?->gte(now()->subDays(30)))),
                'review' => $mine === null && ($this->status === ContractStatus::Completed || ($this->status === ContractStatus::Cancelled && $this->started_at !== null)),
            ],
        ];
    }
}
