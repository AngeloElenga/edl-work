<?php

namespace App\Notifications;

use App\Enums\ApplicationStatus;
use App\Enums\NotificationCategory;
use App\Models\Application;

/** Au candidat : sa candidature change d'étape (sans les commentaires internes). */
class ApplicationStatusChangedNotification extends EdlNotification
{
    public function __construct(
        public readonly Application $application,
        public readonly ApplicationStatus $status,
    ) {}

    public function category(): NotificationCategory
    {
        return NotificationCategory::Applications;
    }

    public function title(): string
    {
        return 'Votre candidature : '.$this->status->label();
    }

    public function body(): string
    {
        $job = $this->application->jobOffer->title;
        $organization = $this->application->jobOffer->organization->name;

        return match ($this->status) {
            ApplicationStatus::Hired => "Félicitations ! {$organization} vous a retenu pour « {$job} ».",
            ApplicationStatus::Offer => "{$organization} vous fait une offre pour « {$job} ».",
            ApplicationStatus::Rejected, ApplicationStatus::Closed => "Votre candidature à « {$job} » chez {$organization} n’a pas été retenue. Ne vous découragez pas : d’autres offres vous attendent sur EDL.",
            default => "Votre candidature à « {$job} » chez {$organization} est passée à l’étape « {$this->status->label()} ».",
        };
    }

    public function link(): ?string
    {
        return '/espace/emploi/candidatures/'.$this->application->public_id;
    }

    public function meta(): array
    {
        return ['application_id' => $this->application->public_id, 'status' => $this->status->value];
    }
}
