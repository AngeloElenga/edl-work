<?php

namespace App\Enums;

/**
 * Pipeline de recrutement en 9 étapes (cahier §B.3), plus le retrait par le candidat.
 */
enum ApplicationStatus: string
{
    case New = 'new';
    case Preselected = 'preselected';
    case Assessment = 'assessment';
    case InterviewScheduled = 'interview_scheduled';
    case InterviewDone = 'interview_done';
    case FinalSelection = 'final_selection';
    case Offer = 'offer';
    case Hired = 'hired';
    case Rejected = 'rejected';
    case Closed = 'closed';
    case Withdrawn = 'withdrawn';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Nouvelle candidature',
            self::Preselected => 'Présélection',
            self::Assessment => 'Évaluation',
            self::InterviewScheduled => 'Entretien programmé',
            self::InterviewDone => 'Entretien effectué',
            self::FinalSelection => 'Sélection finale',
            self::Offer => 'Offre d’emploi',
            self::Hired => 'Recruté',
            self::Rejected => 'Refusée',
            self::Closed => 'Candidature clôturée',
            self::Withdrawn => 'Retirée par le candidat',
        };
    }

    /** Position dans le Kanban (1 à 9). */
    public function stage(): int
    {
        return match ($this) {
            self::New => 1,
            self::Preselected => 2,
            self::Assessment => 3,
            self::InterviewScheduled => 4,
            self::InterviewDone => 5,
            self::FinalSelection => 6,
            self::Offer => 7,
            self::Hired => 8,
            self::Rejected, self::Closed, self::Withdrawn => 9,
        };
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::Hired, self::Rejected, self::Closed, self::Withdrawn], true);
    }

    /** Statuts que l'entreprise peut choisir (le retrait appartient au candidat). */
    public static function recruiterChoices(): array
    {
        return array_values(array_filter(self::cases(), fn (self $s) => $s !== self::Withdrawn));
    }
}
