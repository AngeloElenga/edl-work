<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;

/**
 * Vue interne : membres de l'organisation et équipe de vérification.
 *
 * @mixin \App\Models\Organization
 */
class OrganizationDetailResource extends OrganizationResource
{
    private readonly ?User $viewer;

    /**
     * Dans une collection, Laravel passe l'index de l'élément en 2e argument :
     * on ne garde la valeur que s'il s'agit bien d'un utilisateur.
     */
    public function __construct($resource, mixed $viewer = null)
    {
        parent::__construct($resource);
        $this->viewer = $viewer instanceof User ? $viewer : null;
    }

    public function toArray(Request $request): array
    {
        $role = $this->roleOf($this->viewer ?? $request->user());

        return parent::toArray($request) + [
            'legal_name' => $this->legal_name,
            'legal_form' => $this->legal_form,
            'rccm' => $this->rccm,
            'id_nat' => $this->id_nat,
            'nif' => $this->nif,
            'city_id' => $this->city_id,
            'locality' => $this->locality,
            'commune_id' => $this->commune_id,
            'quartier_id' => $this->quartier_id,
            'status' => $this->status,
            'verification' => [
                'status' => $this->verification_status->value,
                'status_label' => $this->verification_status->label(),
                'level' => $this->verification_level?->value,
                'requested_at' => $this->verification_requested_at?->toIso8601String(),
                'verified_at' => $this->verified_at?->toIso8601String(),
                'note' => $this->verification_note,
            ],
            'my_role' => $role?->value,
            'my_role_label' => $role?->label(),
            'members_count' => $this->memberships()->count(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
