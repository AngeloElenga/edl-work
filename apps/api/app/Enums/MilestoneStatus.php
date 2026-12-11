<?php

namespace App\Enums;

/** État d'un jalon. */
enum MilestoneStatus: string
{
    case Pending = 'pending';
    case InProgress = 'in_progress';
    case Submitted = 'submitted';
    case RevisionRequested = 'revision_requested';
    case Approved = 'approved';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'À faire',
            self::InProgress => 'En cours',
            self::Submitted => 'Livré, à valider',
            self::RevisionRequested => 'Corrections demandées',
            self::Approved => 'Validé',
        };
    }
}
