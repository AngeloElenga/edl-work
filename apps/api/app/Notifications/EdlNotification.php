<?php

namespace App\Notifications;

use App\Enums\ConsentType;
use App\Enums\NotificationCategory;
use App\Models\NotificationPreference;
use App\Models\User;
use App\Notifications\Channels\SmsChannel;
use App\Services\Consent\ConsentService;
use App\Services\Features\Features;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Base de toutes les notifications EDL adressées à un utilisateur.
 *
 * - Toujours enregistrée dans l'application (cloche, historique).
 * - E-mail et SMS selon les préférences, uniquement sur des coordonnées vérifiées.
 * - SMS seulement si l'interrupteur notify_sms est ouvert.
 */
abstract class EdlNotification extends Notification
{
    abstract public function category(): NotificationCategory;

    abstract public function title(): string;

    abstract public function body(): string;

    /** Chemin de la page du frontend à ouvrir (ex. /espace/emploi/candidatures/…). */
    public function link(): ?string
    {
        return null;
    }

    public function meta(): array
    {
        return [];
    }

    public function via(object $notifiable): array
    {
        if ($notifiable instanceof AnonymousNotifiable || ! $notifiable instanceof User) {
            return [];
        }

        $category = $this->category();

        // Les actualités exigent aussi le consentement « marketing ».
        if ($category === NotificationCategory::News && ! app(ConsentService::class)->has($notifiable, ConsentType::Marketing)) {
            return ['database'];
        }

        $channels = ['database'];

        if ($notifiable->routeNotificationFor('mail') && NotificationPreference::wants($notifiable, $category, 'mail')) {
            $channels[] = 'mail';
        }

        if ($notifiable->routeNotificationFor('sms')
            && NotificationPreference::wants($notifiable, $category, 'sms')
            && app(Features::class)->enabled('notify_sms', $notifiable)) {
            $channels[] = SmsChannel::class;
        }

        return $channels;
    }

    public function toArray(object $notifiable): array
    {
        return [
            'category' => $this->category()->value,
            'title' => $this->title(),
            'body' => $this->body(),
            'link' => $this->link(),
            'meta' => $this->meta(),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject($this->title())
            ->greeting('Bonjour '.($notifiable->first_name ?? '').',')
            ->line($this->body());

        if ($this->link()) {
            $message->action('Ouvrir dans EDL', rtrim((string) config('edl.frontend_url'), '/').$this->link());
        }

        return $message->salutation('L’équipe Electronic Digital Lab');
    }

    public function toSms(object $notifiable): string
    {
        return 'EDL : '.$this->body();
    }
}
