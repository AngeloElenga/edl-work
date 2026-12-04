<?php

namespace App\Http\Resources;

use App\Support\Identifier;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\OrganizationInvitation */
class OrganizationInvitationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $identifier = $this->identifier_type === 'email' ? Identifier::email($this->identifier) : Identifier::phone($this->identifier);

        return [
            'id' => $this->id,
            'destination' => $identifier->masked(),
            'role' => $this->role->value,
            'role_label' => $this->role->label(),
            'organization' => $this->whenLoaded('organization', fn () => [
                'id' => $this->organization->public_id,
                'name' => $this->organization->name,
                'slug' => $this->organization->slug,
                'logo_url' => $this->organization->logoUrl(),
            ]),
            'invited_by' => $this->whenLoaded('inviter', fn () => $this->inviter?->full_name),
            'expires_at' => $this->expires_at->toIso8601String(),
        ];
    }
}
