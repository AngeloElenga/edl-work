<?php

namespace App\Enums;

/** Nature d'une leçon. */
enum LessonType: string
{
    case Video = 'video';
    case Document = 'document';
    case Text = 'text';
    case Link = 'link';
    case Quiz = 'quiz';

    public function label(): string
    {
        return match ($this) {
            self::Video => 'Vidéo',
            self::Document => 'Document',
            self::Text => 'Texte',
            self::Link => 'Ressource externe',
            self::Quiz => 'Quiz ou examen',
        };
    }
}
