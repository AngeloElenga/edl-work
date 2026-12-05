<?php

namespace App\Services\Trainings;

use App\Enums\CertificateType;
use App\Enums\EnrollmentStatus;
use App\Enums\SessionStatus;
use App\Exceptions\ApiException;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\LessonProgress;
use App\Models\SessionAttendance;
use App\Models\User;
use App\Notifications\TrainingNotification;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Fin de formation et attestations (§D.8) : conditions calculées par le serveur,
 * délivrance, vérification publique par code, révocation motivée.
 */
class CertificateService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * État des conditions de fin de formation pour une inscription.
     *
     * @return array{lessons: array{done: int, total: int, ok: bool}, attendance: ?array{attended: int, total: int, rate: int, required: int, ok: bool}, exam: ?array{score: ?int, required: int, ok: bool}, completed: bool, certificate_eligible: bool, missing: list<string>}
     */
    public function eligibility(Enrollment $enrollment): array
    {
        $course = $enrollment->course;
        $missing = [];

        $total = $course->lessons()->count();
        $done = $total === 0 ? 0 : LessonProgress::where('enrollment_id', $enrollment->id)->whereNotNull('completed_at')
            ->whereIn('lesson_id', $course->lessons()->select('id'))->count();
        $lessons = ['done' => $done, 'total' => $total, 'ok' => $done >= $total];
        if (! $lessons['ok']) {
            $missing[] = ($total - $done).' leçon(s) à terminer.';
        }

        $attendance = null;
        if ($course->hasSessions()) {
            // Séances tenues : non annulées et déjà commencées.
            $held = $course->sessions()->where('status', '!=', SessionStatus::Cancelled->value)->where('starts_at', '<=', now());
            $heldCount = (clone $held)->count();
            $attended = $heldCount === 0 ? 0 : SessionAttendance::where('enrollment_id', $enrollment->id)->whereIn('session_id', (clone $held)->select('id'))->count();
            $rate = $heldCount === 0 ? 0 : (int) floor($attended * 100 / $heldCount);
            $attendance = [
                'attended' => $attended,
                'total' => $heldCount,
                'rate' => $rate,
                'required' => $course->attendance_threshold,
                'ok' => $heldCount > 0 && $rate >= $course->attendance_threshold,
            ];
            if (! $attendance['ok']) {
                $missing[] = $heldCount === 0 ? 'Aucune séance tenue pour le moment.' : "Présence de {$rate} % (minimum {$course->attendance_threshold} %).";
            }
        }

        $exam = null;
        if ($course->certificate_type === CertificateType::Achievement) {
            $score = $this->examScore($enrollment, $course);
            $exam = ['score' => $score, 'required' => $course->pass_score, 'ok' => $score !== null && $score >= $course->pass_score];
            if (! $exam['ok']) {
                $missing[] = $score === null ? 'Examen final à passer.' : "Note de {$score} % (minimum {$course->pass_score} %).";
            }
        }

        // Participation : la présence suffit (ou le contenu, s'il n'y a pas de séance).
        if ($course->certificate_type === CertificateType::Participation && $attendance !== null) {
            $completed = $attendance['ok'];
            $missing = array_values(array_filter($missing, fn (string $line) => ! str_contains($line, 'leçon')));
        } else {
            $completed = $lessons['ok'] && ($attendance === null || $attendance['ok']) && ($exam === null || $exam['ok']);
        }

        return [
            'lessons' => $lessons,
            'attendance' => $attendance,
            'exam' => $exam,
            'completed' => $completed,
            'certificate_eligible' => $completed && $course->certificate_type !== CertificateType::None,
            'missing' => $completed ? [] : $missing,
        ];
    }

    /** Termine l'inscription et délivre l'attestation si les conditions sont remplies. */
    public function completeIfEligible(Enrollment $enrollment, ?User $by = null): ?Certificate
    {
        if ($enrollment->status !== EnrollmentStatus::Active && $enrollment->status !== EnrollmentStatus::Completed) {
            return null;
        }

        $state = $this->eligibility($enrollment);
        if (! $state['completed']) {
            return null;
        }

        if ($enrollment->status !== EnrollmentStatus::Completed) {
            $enrollment->forceFill([
                'status' => EnrollmentStatus::Completed,
                'completed_at' => now(),
                'final_score' => $state['exam']['score'] ?? $enrollment->final_score,
            ])->save();
        }

        return $state['certificate_eligible'] ? $this->issue($enrollment, $by) : null;
    }

    /** Délivrance (idempotente : une seule attestation par inscription). */
    public function issue(Enrollment $enrollment, ?User $by = null): Certificate
    {
        $created = false;

        $certificate = DB::transaction(function () use ($enrollment, $by, &$created) {
            $existing = Certificate::where('enrollment_id', $enrollment->id)->lockForUpdate()->first();
            if ($existing !== null) {
                return $existing;
            }

            $course = $enrollment->course;
            $type = $course->certificate_type;
            $result = $type === CertificateType::Achievement && $enrollment->final_score !== null
                ? 'Note : '.$enrollment->final_score.' %'
                : null;

            $certificate = new Certificate;
            $certificate->forceFill([
                'enrollment_id' => $enrollment->id,
                'course_id' => $course->id,
                'user_id' => $enrollment->user_id,
                'organization_id' => $course->organization_id,
                'type' => $type,
                'holder_name' => $enrollment->user->full_name,
                'course_title' => $course->title,
                'issuer_name' => $course->organization->name,
                'result' => $result,
                'issued_at' => now(),
                'issued_by' => $by?->id,
            ])->save();
            $created = true;

            return $certificate;
        });

        if ($created) {
            $this->audit->log('certificate.issued', $certificate, $by, newValues: ['code' => $certificate->code, 'type' => $certificate->type->value]);
            $enrollment->user->notify(new TrainingNotification($enrollment, TrainingNotification::CERTIFICATE_ISSUED, $certificate));
        }

        return $certificate;
    }

    /** Délivrance demandée par l'organisme : uniquement si les conditions sont remplies. */
    public function issueFor(Enrollment $enrollment, User $manager): Certificate
    {
        if ($enrollment->course->certificate_type === CertificateType::None) {
            throw new ApiException('Cette formation ne délivre pas d’attestation.', 'no_certificate', 422);
        }

        $state = $this->eligibility($enrollment);
        if (! $state['certificate_eligible']) {
            throw new ApiException('Conditions non remplies : '.implode(' ', $state['missing']), 'not_eligible', 422);
        }

        return $this->completeIfEligible($enrollment, $manager) ?? throw new ApiException('Inscription non active.', 'invalid_status', 422);
    }

    public function revoke(Certificate $certificate, User $manager, string $reason): Certificate
    {
        if ($certificate->revoked_at !== null) {
            throw new ApiException('Cette attestation est déjà révoquée.', 'already_revoked', 422);
        }

        $certificate->forceFill(['revoked_at' => now(), 'revoked_by' => $manager->id, 'revoke_reason' => $reason])->save();
        $this->audit->log('certificate.revoked', $certificate, $manager, reason: $reason);
        $certificate->user->notify(new TrainingNotification($certificate->enrollment, TrainingNotification::CERTIFICATE_REVOKED, $certificate));

        return $certificate;
    }

    /**
     * Clôture d'une formation à séances : chaque inscription en cours est évaluée.
     *
     * @return array{completed: int, certificates: int, not_eligible: int}
     */
    public function finalize(Course $course, User $manager): array
    {
        $result = ['completed' => 0, 'certificates' => 0, 'not_eligible' => 0];

        $course->enrollments()->where('status', EnrollmentStatus::Active->value)->with(['user', 'course.organization'])->get()->each(function (Enrollment $enrollment) use ($manager, &$result) {
            $state = $this->eligibility($enrollment);
            if (! $state['completed']) {
                $result['not_eligible']++;

                return;
            }

            $certificate = $this->completeIfEligible($enrollment, $manager);
            $result['completed']++;
            $result['certificates'] += $certificate !== null ? 1 : 0;
        });

        $this->audit->log('course.finalized', $course, $manager, newValues: $result);

        return $result;
    }

    private function examScore(Enrollment $enrollment, Course $course): ?int
    {
        $exam = $course->lessons()->where('is_final_exam', true)->pluck('id');
        $quizzes = $exam->isNotEmpty() ? $exam : $course->lessons()->where('type', 'quiz')->pluck('id');

        if ($quizzes->isEmpty()) {
            return null;
        }

        $scores = LessonProgress::where('enrollment_id', $enrollment->id)->whereIn('lesson_id', $quizzes)->whereNotNull('best_score')->pluck('best_score');

        // Tous les quiz comptés doivent avoir été passés ; la note retenue est la moyenne des meilleures notes.
        if ($scores->count() < $quizzes->count()) {
            return null;
        }

        return (int) round($scores->avg());
    }
}
