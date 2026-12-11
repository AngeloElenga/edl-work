<?php

namespace App\Enums;

/** Motif d'un litige (cahier §C.6). */
enum DisputeReason: string
{
    case Quality = 'quality';
    case Delay = 'delay';
    case NonDelivery = 'non_delivery';
    case Payment = 'payment';
    case Abandonment = 'abandonment';
    case Behaviour = 'behaviour';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Quality => 'Travail non conforme',
            self::Delay => 'Retard important',
            self::NonDelivery => 'Travail non livré',
            self::Payment => 'Règlement non reçu ou contesté',
            self::Abandonment => 'Abandon de la mission',
            self::Behaviour => 'Comportement inacceptable',
            self::Other => 'Autre motif',
        };
    }
}
