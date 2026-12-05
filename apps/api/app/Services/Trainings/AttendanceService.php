<?php

namespace App\Services\Trainings;

use App\Enums\EnrollmentStatus;
use App\Enums\SessionStatus;
use App\Exceptions\ApiException;
use App\Models\CourseSession;
use App\Models\Enrollment;
use App\Models\SessionAttendance;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Support\SignedToken;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Présence aux séances (§D.4, §G.3) : QR code de l'apprenant (jeton signé, 2 minutes),
 * scanné par le formateur ; saisie manuelle possible et journalisée.
 */
class AttendanceService
{
    public const QR_TTL_SECONDS = 120;

    /** Le QR s'affiche d'une heure avant le début jusqu'à la fin de la séance. */
    private const OPENS_BEFORE_MINUTES = 60;

    public function __construct(private readonly AuditLogger $audit) {}

    /** @return array{token: string, expires_in: int} */
    public function token(Enrollment $enrollment, CourseSession $session): array
    {
        $this->ensureSessionOfCourse($enrollment, $session);

        if ($enrollment->status !== EnrollmentStatus::Active) {
            throw new ApiException('Votre inscription doit être active pour enregistrer votre présence.', 'no_access', 403);
        }

        $this->ensureWindow($session);

        if (SessionAttendance::where('session_id', $session->id)->where('enrollment_id', $enrollment->id)->exists()) {
            throw new ApiException('Votre présence est déjà enregistrée pour cette séance.', 'already_checked_in', 409);
        }

        return [
            'token' => SignedToken::make(['t' => 'session_check_in', 's' => $session->public_id, 'e' => $enrollment->public_id], self::QR_TTL_SECONDS),
            'expires_in' => self::QR_TTL_SECONDS,
        ];
    }

    /** Scan du QR par un formateur ou un gestionnaire de la formation. */
    public function checkIn(string $token, User $scanner): SessionAttendance
    {
        $payload = SignedToken::read($token);

        if ($payload === null || ($payload['t'] ?? null) !== 'session_check_in') {
            throw new ApiException('QR code invalide ou expiré. Demandez à l’apprenant de l’actualiser.', 'qr_invalid', 422);
        }

        $session = CourseSession::where('public_id', $payload['s'] ?? '')->first();
        $enrollment = Enrollment::where('public_id', $payload['e'] ?? '')->with('user')->first();

        if ($session === null || $enrollment === null || (int) $enrollment->course_id !== (int) $session->course_id) {
            throw new ApiException('QR code invalide ou expiré.', 'qr_invalid', 422);
        }

        if (! Gate::forUser($scanner)->allows('teach', $session->course)) {
            throw new ApiException('Cette séance n’appartient pas à vos formations.', 'forbidden', 403);
        }

        if ($enrollment->status !== EnrollmentStatus::Active) {
            throw new ApiException('L’inscription de cet apprenant n’est pas active.', 'invalid_status', 422);
        }

        $this->ensureWindow($session);

        return $this->record($session, $enrollment, $scanner, 'qr');
    }

    /** Présence saisie par le formateur (QR impossible, feuille papier…). */
    public function mark(CourseSession $session, Enrollment $enrollment, User $by, bool $present): ?SessionAttendance
    {
        if ((int) $enrollment->course_id !== (int) $session->course_id) {
            throw new ApiException('Cet apprenant n’est pas inscrit à cette formation.', 'not_enrolled', 422);
        }

        if ($session->status === SessionStatus::Cancelled) {
            throw new ApiException('Cette séance est annulée.', 'session_cancelled', 422);
        }

        if (now()->lt($session->starts_at->copy()->subMinutes(self::OPENS_BEFORE_MINUTES))) {
            throw new ApiException('La présence se saisit à partir du début de la séance.', 'too_early', 422);
        }

        if (! $present) {
            $deleted = SessionAttendance::where('session_id', $session->id)->where('enrollment_id', $enrollment->id)->delete();
            if ($deleted) {
                $this->audit->log('session.attendance_removed', $session, $by, newValues: ['enrollment' => $enrollment->public_id]);
            }

            return null;
        }

        if (! in_array($enrollment->status, [EnrollmentStatus::Active, EnrollmentStatus::Completed], true)) {
            throw new ApiException('L’inscription de cet apprenant n’est pas active.', 'invalid_status', 422);
        }

        return $this->record($session, $enrollment, $by, 'manual');
    }

    private function record(CourseSession $session, Enrollment $enrollment, User $by, string $method): SessionAttendance
    {
        return DB::transaction(function () use ($session, $enrollment, $by, $method) {
            $existing = SessionAttendance::where('session_id', $session->id)->where('enrollment_id', $enrollment->id)->lockForUpdate()->first();

            if ($existing !== null) {
                if ($method === 'qr') {
                    throw new ApiException($enrollment->user->full_name.' est déjà enregistré à '.$existing->checked_in_at->timezone('Africa/Kinshasa')->format('H\hi').'.', 'already_checked_in', 409);
                }

                return $existing;
            }

            $attendance = SessionAttendance::create([
                'session_id' => $session->id,
                'enrollment_id' => $enrollment->id,
                'checked_in_at' => now(),
                'method' => $method,
                'recorded_by' => $by->id,
            ]);

            $this->audit->log('session.checked_in', $session, $by, newValues: ['enrollment' => $enrollment->public_id, 'method' => $method]);

            return $attendance;
        });
    }

    private function ensureSessionOfCourse(Enrollment $enrollment, CourseSession $session): void
    {
        if ((int) $enrollment->course_id !== (int) $session->course_id) {
            throw new ApiException('Séance introuvable.', 'not_found', 404);
        }
    }

    private function ensureWindow(CourseSession $session): void
    {
        if ($session->status !== SessionStatus::Scheduled) {
            throw new ApiException('Cette séance n’a pas lieu.', 'session_cancelled', 422);
        }

        if (now()->lt($session->starts_at->copy()->subMinutes(self::OPENS_BEFORE_MINUTES)) || now()->gt($session->ends_at)) {
            throw new ApiException('Le QR code de présence n’est disponible que pendant la séance (dès une heure avant).', 'outside_window', 422);
        }
    }
}
