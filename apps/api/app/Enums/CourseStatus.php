<?php

namespace App\Enums;

/** Cycle de vie d'une formation : brouillon → publiée → archivée ; suspendue par la modération. */
enum CourseStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Archived = 'archived';
    case Suspended = 'suspended';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Brouillon',
            self::Published => 'Publiée',
            self::Archived => 'Archivée',
            self::Suspended => 'Suspendue',
        };
    }
}
