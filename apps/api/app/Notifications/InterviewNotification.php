<?php

namespace App\Notifications;

use App\Enums\NotificationCategory;
use App\Models\Interview;

/**
 * Messages au candidat sur ses entretiens : créneaux proposés, confirmation, annulation, rappels.
 */
class InterviewNotification extends EdlNotification
{
    public const PROPOSED = 'proposed';

    public const CONFIRMED = 'confirmed';

    public const CANCELLED = 'cancelled';

    public const REMINDER = 'reminder';

    public function __construct(
        public readonly Interview $interview,
        public readonly string $event,
    ) {}

    public function category(): NotificationCategory
    {
        return NotificationCategory::Interviews;
    }

    public function title(): string
    {
        return match ($this->event) {
            self::PROPOSED => 'Entretien proposé : '.$this->jobTitle(),
            self::CONFIRMED => 'Entretien confirmé : '.$this->jobTitle(),
            self::CANCELLED => 'Entretien annulé : '.$this->jobTitle(),
            default => 'Rappel d’entretien : '.$this->jobTitle(),
        };
    }

    public function body(): string
    {
        $organization = $this->interview->organization->name;
        $when = $this->interview->scheduled_at?->timezone('Africa/Kinshasa')->format('d/m/Y à H\hi');

        return match ($this->event) {
            self::PROPOSED => "{$organization} vous propose un entretien pour « {$this->jobTitle()} ». Choisissez un créneau dans votre espace.",
            self::CONFIRMED => "Votre entretien avec {$organization} est confirmé le {$when}.",
            self::CANCELLED => "Votre entretien avec {$organization} a été annulé.",
            default => "Rappel : entretien avec {$organization} le {$when}. Présentez votre QR code EDL à l’accueil.",
        };
    }

    public function link(): ?string
    {
        return '/espace/emploi/entretiens/'.$this->interview->public_id;
    }

    public function meta(): array
    {
        return ['interview_id' => $this->interview->public_id, 'event' => $this->event];
    }

    private function jobTitle(): string
    {
        return $this->interview->application->jobOffer->title;
    }
}
