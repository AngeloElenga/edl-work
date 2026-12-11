<?php

namespace App\Http\Resources\Marketplace;

use App\Enums\MilestoneStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Contrat dans une liste. Attendus : client.profile, provider.profile, milestones, organization.
 *
 * @mixin \App\Models\Contract
 */
class ContractCardResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $milestones = $this->relationLoaded('milestones') ? $this->milestones : collect();
        $role = $this->isProvider($user) ? 'provider' : 'client';

        return [
            'id' => $this->public_id,
            'reference' => $this->reference,
            'title' => $this->title,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'role' => $role,
            'amount' => $this->amount,
            'currency' => $this->currency->value,
            'starts_on' => $this->starts_on?->toDateString(),
            'due_on' => $this->due_on?->toDateString(),
            'progress' => [
                'approved' => $milestones->where('status', MilestoneStatus::Approved)->count(),
                'total' => $milestones->count(),
                'awaiting_review' => $milestones->where('status', MilestoneStatus::Submitted)->count(),
            ],
            'counterpart' => Party::user($role === 'provider' ? $this->client : $this->provider),
            'organization' => $this->organization ? ['id' => $this->organization->public_id, 'name' => $this->organization->name] : null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
