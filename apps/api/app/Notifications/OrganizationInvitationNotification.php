<?php

namespace App\Notifications;

use App\Enums\OrganizationRole;
use App\Models\Organization;
use App\Models\User;
use App\Notifications\Channels\SmsChannel;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrganizationInvitationNotification extends Notification
{
    public function __construct(
        public readonly Organization $organization,
        public readonly User $inviter,
        public readonly OrganizationRole $role,
    ) {}

    public function via(object $notifiable): array
    {
        return isset($notifiable->routes['mail']) ? ['mail'] : [SmsChannel::class];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Invitation à rejoindre '.$this->organization->name.' sur EDL')
            ->greeting('Bonjour,')
            ->line($this->inviter->full_name.' vous invite à rejoindre « '.$this->organization->name.' » en tant que '.mb_strtolower($this->role->label()).'.')
            ->line('Connectez-vous ou créez votre compte EDL avec cette adresse e-mail pour accepter l’invitation.')
            ->line('L’invitation est valable '.config('edl.organizations.invitation_ttl_days').' jours.')
            ->salutation('L’équipe Electronic Digital Lab');
    }

    public function toSms(object $notifiable): string
    {
        return 'EDL : '.$this->inviter->full_name.' vous invite à rejoindre '.$this->organization->name
            .'. Connectez-vous à EDL avec ce numéro pour accepter.';
    }
}
