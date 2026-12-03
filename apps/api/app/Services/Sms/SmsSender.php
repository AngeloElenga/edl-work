<?php

namespace App\Services\Sms;

/**
 * Envoi de SMS. L'implémentation réelle dépendra du fournisseur choisi
 * (agrégateur local, Africa's Talking, Twilio…).
 */
interface SmsSender
{
    public function send(string $to, string $message): void;
}
