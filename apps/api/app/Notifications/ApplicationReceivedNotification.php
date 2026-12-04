<?php

namespace App\Notifications;

use App\Enums\NotificationCategory;
use App\Models\Application;

/** À l'équipe de recrutement : nouvelle candidature reçue. */
class ApplicationReceivedNotification extends EdlNotification
{
    public function __construct(public readonly Application $application) {}

    public function category(): NotificationCategory
    {
        return NotificationCategory::Applications;
    }

    public function title(): string
    {
        return 'Nouvelle candidature : '.$this->application->jobOffer->title;
    }

    public function body(): string
    {
        return $this->application->candidate->full_name.' a postulé à « '.$this->application->jobOffer->title.' ».';
    }

    public function link(): ?string
    {
        $organization = $this->application->jobOffer->loadMissing('organization')->organization;

        return '/espace/organisations/'.$organization->public_id.'/candidatures/'.$this->application->public_id;
    }

    public function meta(): array
    {
        return ['application_id' => $this->application->public_id, 'job_id' => $this->application->jobOffer->public_id];
    }
}
