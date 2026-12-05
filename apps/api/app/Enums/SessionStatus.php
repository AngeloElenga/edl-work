<?php

namespace App\Enums;

/** État d'une session (atelier en présentiel ou classe virtuelle). */
enum SessionStatus: string
{
    case Scheduled = 'scheduled';
    case Cancelled = 'cancelled';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Programmée',
            self::Cancelled => 'Annulée',
            self::Completed => 'Terminée',
        };
    }
}
