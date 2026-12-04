<?php

namespace App\Notifications;

use App\Enums\NotificationCategory;
use App\Models\Organization;

/** Au propriétaire et aux administrateurs : résultat de la vérification. */
class OrganizationVerificationNotification extends EdlNotification
{
    public function __construct(
        public readonly Organization $organization,
        public readonly bool $approved,
    ) {}

    public function category(): NotificationCategory
    {
        return NotificationCategory::Organizations;
    }

    public function title(): string
    {
        return $this->approved
            ? '« '.$this->organization->name.' » est vérifiée'
            : 'Vérification refusée : '.$this->organization->name;
    }

    public function body(): string
    {
        return $this->approved
            ? 'Votre organisation affiche désormais le badge « '.$this->organization->verification_level?->badge().' ».'
            : 'Motif : '.$this->organization->verification_note.' Vous pouvez corriger vos documents et refaire une demande.';
    }

    public function link(): ?string
    {
        return '/espace/organisations/'.$this->organization->public_id;
    }
}
