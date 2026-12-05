<?php

namespace App\Http\Resources\Trainings;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Attestation, telle qu'affichée à son titulaire et sur la page publique de vérification.
 * Attendu : organization.
 *
 * @mixin \App\Models\Certificate
 */
class CertificateResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'code' => $this->code,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'holder_name' => $this->holder_name,
            'course_title' => $this->course_title,
            'issuer' => [
                'name' => $this->issuer_name,
                'slug' => $this->relationLoaded('organization') ? $this->organization?->slug : null,
                'verified' => $this->relationLoaded('organization') ? (bool) $this->organization?->isVerified() : false,
            ],
            'result' => $this->result,
            'issued_at' => $this->issued_at->toIso8601String(),
            'valid' => $this->isValid(),
            'status_label' => $this->isValid() ? 'Valide' : 'Révoquée',
            'revoked_at' => $this->revoked_at?->toIso8601String(),
            'revoke_reason' => $this->revoke_reason,
            'notice' => 'Attestation délivrée par l’organisme de formation sous sa responsabilité. Elle ne constitue pas un diplôme reconnu par l’État.',
        ];
    }
}
