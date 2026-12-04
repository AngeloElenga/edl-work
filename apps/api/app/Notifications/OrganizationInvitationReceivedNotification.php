<?php

namespace App\Notifications;

use App\Enums\NotificationCategory;
use App\Models\OrganizationInvitation;

/** Dans l'application, pour une personne déjà inscrite : invitation à rejoindre une organisation. */
class OrganizationInvitationReceivedNotification extends EdlNotification
{
    public function __construct(public readonly OrganizationInvitation $invitation) {}

    public function category(): NotificationCategory
    {
        return NotificationCategory::Organizations;
    }

    /** L'e-mail ou le SMS d'invitation est déjà envoyé à part : ici, uniquement dans l'application. */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function title(): string
    {
        return 'Invitation : '.$this->invitation->organization->name;
    }

    public function body(): string
    {
        return 'Vous êtes invité à rejoindre « '.$this->invitation->organization->name.' » en tant que '.mb_strtolower($this->invitation->role->label()).'.';
    }

    public function link(): ?string
    {
        return '/espace/organisations/invitations';
    }

    public function meta(): array
    {
        return ['invitation_id' => $this->invitation->id];
    }
}
