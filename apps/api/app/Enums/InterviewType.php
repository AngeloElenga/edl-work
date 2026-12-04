<?php

namespace App\Enums;

enum InterviewType: string
{
    case InPerson = 'in_person';
    case Video = 'video';
    case Phone = 'phone';

    public function label(): string
    {
        return match ($this) {
            self::InPerson => 'En présentiel',
            self::Video => 'En visioconférence',
            self::Phone => 'Par téléphone',
        };
    }
}
