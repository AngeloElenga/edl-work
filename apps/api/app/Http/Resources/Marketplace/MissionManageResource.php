<?php

namespace App\Http\Resources\Marketplace;

use Illuminate\Http\Request;

/**
 * Mission vue par son client : tout, y compris l'adresse précise, les invitations et le contrat.
 *
 * @mixin \App\Models\Mission
 */
class MissionManageResource extends MissionResource
{
    public function toArray(Request $request): array
    {
        $contract = $this->relationLoaded('contract') ? $this->contract : null;

        return [
            ...parent::toArray($request),
            'category_id' => $this->category_id,
            'organization' => $this->organization ? ['id' => $this->organization->public_id, 'name' => $this->organization->name] : null,
            'city_id' => $this->city_id,
            'commune_id' => $this->commune_id,
            'quartier_id' => $this->quartier_id,
            'quartier_name' => $this->quartier_name,
            'locality' => $this->locality,
            'address' => $this->address,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'moderation_reason' => $this->moderation_reason,
            'cancel_reason' => $this->cancel_reason,
            'views_count' => $this->views_count,
            'shortlisted_count' => (int) ($this->shortlisted_count ?? 0),
            'invitations' => $this->relationLoaded('invitations') ? $this->invitations->map(fn ($invitation) => [
                'provider' => Party::user($invitation->provider),
                'quoted' => (bool) ($invitation->quoted ?? false),
                'invited_at' => $invitation->created_at?->toIso8601String(),
            ])->values() : [],
            'contract' => $contract ? ['id' => $contract->public_id, 'reference' => $contract->reference, 'status' => $contract->status->value, 'status_label' => $contract->status->label()] : null,
        ];
    }
}
