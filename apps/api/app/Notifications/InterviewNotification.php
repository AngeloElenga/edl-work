<?php

namespace App\Notifications;

use App\Models\Interview;
use App\Notifications\Channels\SmsChannel;
use App\Services\Features\Features;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Messages au candidat sur ses entretiens : créneaux proposés, confirmation, annulation, rappels.
 * Envoyés sur ses coordonnées vérifiées (SMS seulement si l'interrupteur notify_sms est ouvert).
 */
class InterviewNotification extends Notification
{
    public const PROPOSED = 'proposed';

    public const CONFIRMED = 'confirmed';

    public const CANCELLED = 'cancelled';

    public const REMINDER = 'reminder';

    public function __construct(
        public readonly Interview $interview,
        public readonly string $event,
    ) {}

    public function via(object $notifiable): array
    {
        $channels = [];

        if ($notifiable->routeNotificationFor('mail')) {
            $channels[] = 'mail';
        }

        if ($notifiable->routeNotificationFor('sms') && app(Features::class)->enabled('notify_sms', $notifiable)) {
            $channels[] = SmsChannel::class;
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->subject())
            ->greeting('Bonjour '.$notifiable->first_name.',')
            ->line($this->text())
            ->line('Retrouvez les détails dans votre espace EDL, rubrique « Mes entretiens ».')
            ->salutation('L’équipe Electronic Digital Lab');
    }

    public function toSms(object $notifiable): string
    {
        return 'EDL : '.$this->text();
    }

    private function subject(): string
    {
        return match ($this->event) {
            self::PROPOSED => 'Entretien proposé : '.$this->jobTitle(),
            self::CONFIRMED => 'Entretien confirmé : '.$this->jobTitle(),
            self::CANCELLED => 'Entretien annulé : '.$this->jobTitle(),
            default => 'Rappel d’entretien : '.$this->jobTitle(),
        };
    }

    private function text(): string
    {
        $organization = $this->interview->organization->name;
        $when = $this->interview->scheduled_at?->timezone('Africa/Kinshasa')->format('d/m/Y à H\hi');

        return match ($this->event) {
            self::PROPOSED => "{$organization} vous propose un entretien pour « {$this->jobTitle()} ». Choisissez un créneau dans votre espace.",
            self::CONFIRMED => "Votre entretien avec {$organization} est confirmé le {$when}.",
            self::CANCELLED => "Votre entretien avec {$organization} a été annulé.",
            default => "Rappel : entretien avec {$organization} le {$when}. Présentez votre QR code EDL à l’accueil.",
        };
    }

    private function jobTitle(): string
    {
        return $this->interview->application->jobOffer->title;
    }
}
