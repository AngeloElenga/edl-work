<?php

namespace App\Notifications;

use App\Enums\NotificationCategory;
use App\Models\Certificate;
use App\Models\CourseSession;
use App\Models\Enrollment;

/** Messages à l'apprenant : inscription, règlement, séances, attestation. */
class TrainingNotification extends EdlNotification
{
    public const ENROLLED = 'enrolled';

    public const ASSIGNED = 'assigned';

    public const PAYMENT_CONFIRMED = 'payment_confirmed';

    public const REFUNDED = 'refunded';

    public const CANCELLED = 'cancelled';

    public const SESSION_CANCELLED = 'session_cancelled';

    public const SESSION_REMINDER = 'session_reminder';

    public const CERTIFICATE_ISSUED = 'certificate_issued';

    public const CERTIFICATE_REVOKED = 'certificate_revoked';

    public function __construct(
        public readonly Enrollment $enrollment,
        public readonly string $event,
        public readonly Certificate|CourseSession|null $subject = null,
    ) {}

    public function category(): NotificationCategory
    {
        return NotificationCategory::Trainings;
    }

    public function title(): string
    {
        $course = $this->course();

        return match ($this->event) {
            self::ENROLLED => 'Inscription enregistrée : '.$course,
            self::ASSIGNED => 'Formation à suivre : '.$course,
            self::PAYMENT_CONFIRMED => 'Inscription confirmée : '.$course,
            self::REFUNDED => 'Remboursement effectué : '.$course,
            self::CANCELLED => 'Inscription annulée : '.$course,
            self::SESSION_CANCELLED => 'Séance annulée : '.$course,
            self::SESSION_REMINDER => 'Rappel de séance : '.$course,
            self::CERTIFICATE_ISSUED => 'Attestation délivrée : '.$course,
            default => 'Attestation révoquée : '.$course,
        };
    }

    public function body(): string
    {
        $organization = $this->enrollment->course->organization->name;
        $when = $this->subject instanceof CourseSession ? $this->subject->starts_at->timezone('Africa/Kinshasa')->format('d/m/Y à H\hi') : null;
        $amount = $this->enrollment->amount !== null ? number_format($this->enrollment->amount, 0, ',', ' ').' '.$this->enrollment->currency?->value : null;

        return match ($this->event) {
            self::ENROLLED => $this->enrollment->status->value === 'pending_payment'
                ? "Votre inscription est enregistrée. Réglez {$amount} auprès de {$organization} : l’accès s’ouvre dès que l’organisme confirme votre règlement."
                : "Vous êtes inscrit à « {$this->course()} ». Bonne formation !",
            self::ASSIGNED => "{$organization} vous a inscrit à la formation « {$this->course()} »".($this->enrollment->due_at ? ', à terminer avant le '.$this->enrollment->due_at->format('d/m/Y') : '').'.',
            self::PAYMENT_CONFIRMED => "{$organization} a confirmé votre inscription. Le contenu et les séances sont accessibles dans votre espace.",
            self::REFUNDED => "{$organization} indique vous avoir remboursé {$amount}.",
            self::CANCELLED => "{$organization} a annulé votre inscription".($this->enrollment->cancel_reason ? ' : '.$this->enrollment->cancel_reason : '.'),
            self::SESSION_CANCELLED => "La séance du {$when} est annulée".($this->subject instanceof CourseSession && $this->subject->cancel_reason ? ' : '.$this->subject->cancel_reason : '.'),
            self::SESSION_REMINDER => "Séance le {$when}. Présentez votre QR code de présence au formateur.",
            self::CERTIFICATE_ISSUED => 'Félicitations ! Votre attestation est disponible dans votre espace'.($this->subject instanceof Certificate ? ' (code '.$this->subject->code.').' : '.'),
            default => "{$organization} a révoqué votre attestation".($this->subject instanceof Certificate && $this->subject->revoke_reason ? ' : '.$this->subject->revoke_reason : '.'),
        };
    }

    public function link(): ?string
    {
        return '/espace/formations/'.$this->enrollment->public_id;
    }

    public function meta(): array
    {
        return ['enrollment_id' => $this->enrollment->public_id, 'event' => $this->event];
    }

    private function course(): string
    {
        return $this->enrollment->course->title;
    }
}
