<?php

namespace App\Enums;

/** Règlement d'un jalon. Sans paiement en ligne (module Finances), le client déclare, le prestataire confirme. */
enum MilestonePaymentStatus: string
{
    case Unpaid = 'unpaid';
    case Declared = 'declared';
    case Confirmed = 'confirmed';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Non réglé',
            self::Declared => 'Règlement déclaré par le client',
            self::Confirmed => 'Réception confirmée par le prestataire',
        };
    }
}
