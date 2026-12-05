<?php

namespace App\Services\Trainings;

use App\Enums\CourseStatus;
use App\Enums\CourseVisibility;
use App\Enums\EnrollmentStatus;
use App\Enums\OrganizationRole;
use App\Enums\PaymentStatus;
use App\Exceptions\ApiException;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use App\Notifications\TrainingManagerNotification;
use App\Notifications\TrainingNotification;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Inscriptions (§D.4) : places limitées, règlement confirmé par l'organisme (pas de paiement
 * en ligne avant le module Finances), annulation et remboursement à effectuer.
 */
class EnrollmentService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function enroll(Course $course, User $user): Enrollment
    {
        if ($user->isStaff()) {
            throw new ApiException('Un compte de l’équipe d’administration ne peut pas s’inscrire à une formation. Utilisez un compte personnel.', 'staff_account', 403);
        }

        $enrollment = DB::transaction(function () use ($course, $user) {
            // Verrou sur la formation : deux inscriptions simultanées ne dépassent pas la capacité.
            $course = Course::whereKey($course->id)->lockForUpdate()->firstOrFail();

            $this->ensureOpenFor($course, $user);

            $existing = Enrollment::where('course_id', $course->id)->where('user_id', $user->id)->lockForUpdate()->first();
            if ($existing !== null && $existing->status !== EnrollmentStatus::Cancelled) {
                throw new ApiException('Vous êtes déjà inscrit à cette formation.', 'already_enrolled', 409);
            }

            if ($course->seatsLeft() === 0) {
                throw new ApiException('Cette formation est complète.', 'course_full', 422);
            }

            $free = $course->isFree();
            $enrollment = $existing ?? new Enrollment;
            $enrollment->forceFill([
                'course_id' => $course->id,
                'user_id' => $user->id,
                'status' => $free ? EnrollmentStatus::Active : EnrollmentStatus::PendingPayment,
                'payment_status' => $free ? PaymentStatus::Free : PaymentStatus::Pending,
                'amount' => $free ? null : $course->price_amount,
                'currency' => $free ? null : $course->price_currency,
                'payment_reference' => null,
                'payment_confirmed_by' => null,
                'payment_confirmed_at' => null,
                'progress_percent' => 0,
                'final_score' => null,
                'enrolled_at' => now(),
                'completed_at' => null,
                'cancelled_at' => null,
                'cancel_reason' => null,
            ])->save();

            // Un retour après annulation repart de zéro.
            $enrollment->progress()->delete();
            $enrollment->attempts()->delete();
            $enrollment->attendances()->delete();

            return $enrollment;
        });

        $enrollment->setRelation('course', $course);
        $user->notify(new TrainingNotification($enrollment, TrainingNotification::ENROLLED));
        Notification::send($course->organization->usersWithRole(OrganizationRole::Recruiter), new TrainingManagerNotification($enrollment->setRelation('user', $user)));

        return $enrollment;
    }

    /** Affectation d'une formation interne à des membres de l'organisation (§D.9). */
    public function assign(Course $course, User $manager, User $member, ?string $dueAt): Enrollment
    {
        if ($course->organization->roleOf($member) === null) {
            throw new ApiException('Seuls les membres de l’organisation peuvent recevoir une formation.', 'not_member', 422);
        }

        $enrollment = DB::transaction(function () use ($course, $manager, $member, $dueAt) {
            $enrollment = Enrollment::where('course_id', $course->id)->where('user_id', $member->id)->lockForUpdate()->first();

            if ($enrollment !== null && $enrollment->status !== EnrollmentStatus::Cancelled) {
                $enrollment->forceFill(['due_at' => $dueAt, 'assigned_by' => $manager->id])->save();

                return $enrollment;
            }

            $enrollment ??= new Enrollment;
            $enrollment->forceFill([
                'course_id' => $course->id,
                'user_id' => $member->id,
                'status' => EnrollmentStatus::Active,
                'payment_status' => $course->isFree() ? PaymentStatus::Free : PaymentStatus::Waived,
                'amount' => null,
                'currency' => null,
                'assigned_by' => $manager->id,
                'due_at' => $dueAt,
                'progress_percent' => 0,
                'final_score' => null,
                'enrolled_at' => now(),
                'completed_at' => null,
                'cancelled_at' => null,
                'cancel_reason' => null,
            ])->save();

            return $enrollment;
        });

        if ($enrollment->wasRecentlyCreated || $enrollment->wasChanged('status')) {
            $member->notify(new TrainingNotification($enrollment->setRelation('course', $course), TrainingNotification::ASSIGNED));
        }

        return $enrollment;
    }

    public function confirmPayment(Enrollment $enrollment, User $manager, ?string $reference): Enrollment
    {
        $this->ensurePaymentStatus($enrollment, [PaymentStatus::Pending]);

        $enrollment->forceFill([
            'status' => EnrollmentStatus::Active,
            'payment_status' => PaymentStatus::Paid,
            'payment_reference' => $reference,
            'payment_confirmed_by' => $manager->id,
            'payment_confirmed_at' => now(),
        ])->save();

        $this->audit->log('enrollment.payment_confirmed', $enrollment, $manager, newValues: ['amount' => $enrollment->amount, 'currency' => $enrollment->currency?->value, 'reference' => $reference]);
        $enrollment->user->notify(new TrainingNotification($enrollment, TrainingNotification::PAYMENT_CONFIRMED));

        return $enrollment;
    }

    public function waive(Enrollment $enrollment, User $manager, string $reason): Enrollment
    {
        $this->ensurePaymentStatus($enrollment, [PaymentStatus::Pending]);

        $enrollment->forceFill([
            'status' => EnrollmentStatus::Active,
            'payment_status' => PaymentStatus::Waived,
            'payment_confirmed_by' => $manager->id,
            'payment_confirmed_at' => now(),
        ])->save();

        $this->audit->log('enrollment.payment_waived', $enrollment, $manager, reason: $reason);
        $enrollment->user->notify(new TrainingNotification($enrollment, TrainingNotification::PAYMENT_CONFIRMED));

        return $enrollment;
    }

    public function markRefunded(Enrollment $enrollment, User $manager, ?string $reference): Enrollment
    {
        $this->ensurePaymentStatus($enrollment, [PaymentStatus::RefundDue]);

        $enrollment->forceFill(['payment_status' => PaymentStatus::Refunded, 'payment_reference' => $reference ?? $enrollment->payment_reference])->save();
        $this->audit->log('enrollment.refunded', $enrollment, $manager, newValues: ['reference' => $reference]);
        $enrollment->user->notify(new TrainingNotification($enrollment, TrainingNotification::REFUNDED));

        return $enrollment;
    }

    /** Annulation par l'apprenant ($by = null) ou par l'organisme. Un règlement reçu devient « à rembourser ». */
    public function cancel(Enrollment $enrollment, ?User $by, ?string $reason, bool $notify = true): Enrollment
    {
        if (! in_array($enrollment->status, [EnrollmentStatus::Active, EnrollmentStatus::PendingPayment], true)) {
            throw new ApiException('Cette inscription ne peut plus être annulée.', 'invalid_status', 422);
        }

        if ($enrollment->certificate()->exists()) {
            throw new ApiException('Une attestation a déjà été délivrée pour cette inscription.', 'certificate_issued', 422);
        }

        $payment = match ($enrollment->payment_status) {
            PaymentStatus::Paid => PaymentStatus::RefundDue,
            PaymentStatus::Pending => PaymentStatus::Free,
            default => $enrollment->payment_status,
        };

        $enrollment->forceFill([
            'status' => EnrollmentStatus::Cancelled,
            'payment_status' => $payment,
            'cancelled_at' => now(),
            'cancel_reason' => $reason,
        ])->save();

        if ($by !== null) {
            $this->audit->log('enrollment.cancelled', $enrollment, $by, reason: $reason);
            if ($notify) {
                $enrollment->user->notify(new TrainingNotification($enrollment, TrainingNotification::CANCELLED));
            }
        }

        return $enrollment;
    }

    private function ensureOpenFor(Course $course, User $user): void
    {
        if ($course->status !== CourseStatus::Published || ! $course->organization->isActive()) {
            throw new ApiException('Les inscriptions ne sont pas ouvertes pour cette formation.', 'course_closed', 422);
        }

        if ($course->visibility === CourseVisibility::Internal && $course->organization->roleOf($user) === null) {
            throw new ApiException('Formation réservée aux membres de l’organisation.', 'internal_course', 403);
        }

        if ($course->enrollment_deadline !== null && $course->enrollment_deadline->isPast() && ! $course->enrollment_deadline->isToday()) {
            throw new ApiException('La date limite d’inscription est passée.', 'deadline_passed', 422);
        }

        if ($course->hasSessions() && ! $course->hasOnlineContent()) {
            $upcoming = $course->sessions()->where('status', 'scheduled')->where('ends_at', '>', now())->exists();
            if (! $upcoming) {
                throw new ApiException('Aucune séance à venir : les inscriptions sont fermées.', 'no_upcoming_session', 422);
            }
        }
    }

    /** @param list<PaymentStatus> $allowed */
    private function ensurePaymentStatus(Enrollment $enrollment, array $allowed): void
    {
        if (! in_array($enrollment->payment_status, $allowed, true)) {
            throw new ApiException('Action impossible pour ce règlement ('.$enrollment->payment_status->label().').', 'invalid_payment_status', 422);
        }
    }
}
