<?php

namespace App\Enums;

enum InterviewRecommendation: string
{
    case Hire = 'hire';
    case Maybe = 'maybe';
    case NoHire = 'no_hire';

    public function label(): string
    {
        return match ($this) {
            self::Hire => 'À retenir',
            self::Maybe => 'À revoir',
            self::NoHire => 'À ne pas retenir',
        };
    }
}
