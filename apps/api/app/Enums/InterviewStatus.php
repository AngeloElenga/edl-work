<?php

namespace App\Enums;

enum InterviewStatus: string
{
    case Proposed = 'proposed';
    case RescheduleRequested = 'reschedule_requested';
    case Confirmed = 'confirmed';
    case Completed = 'completed';
    case NoShow = 'no_show';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Proposed => 'Créneaux proposés',
            self::RescheduleRequested => 'Autres créneaux demandés',
            self::Confirmed => 'Confirmé',
            self::Completed => 'Effectué',
            self::NoShow => 'Candidat absent',
            self::Cancelled => 'Annulé',
        };
    }

    public function isActive(): bool
    {
        return in_array($this, [self::Proposed, self::RescheduleRequested, self::Confirmed], true);
    }
}
