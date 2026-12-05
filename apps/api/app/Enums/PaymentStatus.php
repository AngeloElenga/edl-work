<?php

namespace App\Enums;

/** Règlement d'une inscription. Le paiement en ligne viendra avec le module Finances : en attendant, l'organisme confirme lui-même un règlement reçu. */
enum PaymentStatus: string
{
    case Free = 'free';
    case Pending = 'pending';
    case Paid = 'paid';
    case Waived = 'waived';
    case RefundDue = 'refund_due';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Free => 'Gratuite',
            self::Pending => 'En attente',
            self::Paid => 'Payée',
            self::Waived => 'Offerte par l’organisme',
            self::RefundDue => 'Remboursement à effectuer',
            self::Refunded => 'Remboursée',
        };
    }
}
