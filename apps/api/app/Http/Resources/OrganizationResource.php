<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Fiche publique d'une organisation.
 *
 * @mixin \App\Models\Organization
 */
class OrganizationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $sectors = config('edl.organizations.sectors');

        return [
            'id' => $this->public_id,
            'slug' => $this->slug,
            'name' => $this->name,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'registration_type' => $this->registration_type->value,
            'registration_label' => $this->registration_type->label(),
            'sector' => $this->sector,
            'sector_label' => $this->sector ? ($sectors[$this->sector] ?? null) : null,
            'description' => $this->description,
            'logo_url' => $this->logoUrl(),
            'size' => $this->size?->value,
            'size_label' => $this->size?->label(),
            'founded_year' => $this->founded_year,
            'email' => $this->email,
            'phone' => $this->phone,
            'website' => $this->website,
            'location' => [
                'city' => $this->city?->name ?? $this->locality,
                'commune' => $this->commune?->name,
                'quartier' => $this->quartier?->name ?? $this->quartier_name,
                'address' => $this->address,
            ],
            // Le badge n'apparaît qu'une fois la vérification accordée.
            'verified' => $this->isVerified(),
            'verification_badge' => $this->isVerified() ? $this->verification_level?->badge() : null,
        ];
    }
}
