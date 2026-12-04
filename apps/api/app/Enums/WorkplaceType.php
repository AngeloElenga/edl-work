<?php

namespace App\Enums;

enum WorkplaceType: string
{
    case OnSite = 'on_site';
    case Remote = 'remote';
    case Hybrid = 'hybrid';

    public function label(): string
    {
        return match ($this) {
            self::OnSite => 'Sur site',
            self::Remote => 'Télétravail',
            self::Hybrid => 'Hybride',
        };
    }
}
