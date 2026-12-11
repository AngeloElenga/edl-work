<?php

namespace App\Enums;

/** Lieu de réalisation d'une mission. */
enum MissionWorkplace: string
{
    case OnSite = 'on_site';
    case Remote = 'remote';
    case Hybrid = 'hybrid';

    public function label(): string
    {
        return match ($this) {
            self::OnSite => 'Sur place',
            self::Remote => 'À distance',
            self::Hybrid => 'Sur place et à distance',
        };
    }
}
