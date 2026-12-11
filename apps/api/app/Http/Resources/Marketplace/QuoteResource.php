<?php

namespace App\Http\Resources\Marketplace;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Devis. Pour le client : avec le prestataire (provider.providerProfile…) et la correspondance.
 * Pour le prestataire : avec la mission (carte) et le contrat éventuel.
 *
 * @mixin \App\Models\Quote
 */
class QuoteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $profile = $this->relationLoaded('provider') ? $this->provider?->providerProfile : null;

        return [
            'id' => $this->public_id,
            'amount' => $this->amount,
            'currency' => $this->currency->value,
            'delivery_days' => $this->delivery_days,
            'starts_on' => $this->starts_on?->toDateString(),
            'message' => $this->message,
            'milestones' => $this->milestones,
            'warranty' => $this->warranty,
            'conditions' => $this->conditions,
            'valid_until' => $this->valid_until?->toDateString(),
            'expired' => $this->isExpired(),
            'ai_assisted' => $this->ai_assisted,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'shortlisted' => $this->shortlisted,
            'decision_reason' => $this->decision_reason,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'provider' => $this->when($profile !== null, fn () => (new ProviderCardResource($profile))->toArray($request)),
            'match' => $this->when(isset($this->match), fn () => $this->match),
            'mission' => $this->when($this->relationLoaded('mission') && (int) $this->provider_id === (int) $request->user()?->id, fn () => (new MissionCardResource($this->mission))->toArray($request)),
            'contract_id' => $this->when($this->relationLoaded('contract'), fn () => $this->contract?->public_id),
        ];
    }
}
