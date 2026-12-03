<?php

namespace App\Notifications;

use App\Enums\OtpChannel;
use App\Enums\OtpPurpose;
use App\Notifications\Channels\SmsChannel;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Envoie un code à usage unique. Envoi immédiat (pas de file d'attente) :
 * l'utilisateur attend le code à l'écran.
 */
class OtpCodeNotification extends Notification
{
    public function __construct(
        public readonly string $code,
        public readonly OtpPurpose $purpose,
        public readonly OtpChannel $channel,
        public readonly int $ttlMinutes,
    ) {}

    public function via(object $notifiable): array
    {
        return [$this->channel === OtpChannel::Email ? 'mail' : SmsChannel::class];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Votre code EDL : '.$this->code)
            ->greeting('Bonjour,')
            ->line('Voici votre code pour la '.$this->purpose->label().' :')
            ->line('**'.$this->code.'**')
            ->line('Ce code expire dans '.$this->ttlMinutes.' minutes.')
            ->line('Ne le communiquez à personne. EDL ne vous le demandera jamais par téléphone.')
            ->salutation('L’équipe Electronic Digital Lab');
    }

    public function toSms(object $notifiable): string
    {
        return 'EDL : votre code est '.$this->code.'. Valable '.$this->ttlMinutes.' min. Ne le partagez avec personne.';
    }
}
