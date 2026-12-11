<?php

namespace App\Http\Resources\Marketplace;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Litige avec ses messages. Attendus : contract (client, provider), opener, mediator, milestone, messages.author.profile. */
class DisputeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $contract = $this->contract;

        return [
            'id' => $this->public_id,
            'reference' => $this->reference,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'reason' => $this->reason->value,
            'reason_label' => $this->reason->label(),
            'description' => $this->description,
            'desired_outcome' => $this->desired_outcome,
            'milestone' => $this->milestone ? ['id' => $this->milestone->public_id, 'title' => $this->milestone->title, 'amount' => $this->milestone->amount] : null,
            'opened_by' => [
                'full_name' => $this->opener?->full_name,
                'side' => $contract->isProvider($this->opener) ? 'provider' : 'client',
            ],
            'mediator' => $this->mediator?->full_name,
            'outcome' => $this->outcome?->value,
            'outcome_label' => $this->outcome?->label(),
            'contract_action' => $this->contract_action,
            'resolution' => $this->resolution,
            'contract' => [
                'id' => $contract->public_id,
                'reference' => $contract->reference,
                'title' => $contract->title,
                'amount' => $contract->amount,
                'currency' => $contract->currency->value,
                'status' => $contract->status->value,
                'status_label' => $contract->status->label(),
                'client' => Party::user($contract->client),
                'provider' => Party::user($contract->provider),
            ],
            'messages' => MessageResource::collection($this->messages)->toArray($request),
            'created_at' => $this->created_at?->toIso8601String(),
            'mediation_started_at' => $this->mediation_started_at?->toIso8601String(),
            'resolved_at' => $this->resolved_at?->toIso8601String(),
        ];
    }
}
