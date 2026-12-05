<?php

namespace App\Services\Jobs;

use App\Enums\ApplicationStatus;
use App\Enums\PlatformRole;
use App\Exceptions\ApiException;
use App\Models\Application;
use App\Models\JobOffer;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use App\Enums\OrganizationRole;
use App\Notifications\ApplicationReceivedNotification;
use App\Notifications\ApplicationStatusChangedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Candidatures et pipeline de recrutement (cahier §B.2, §B.3).
 *
 * - Un candidat postule une seule fois par offre, tant qu'elle est ouverte.
 * - Seule l'équipe de recrutement fait avancer la candidature ; chaque changement est historisé.
 * - Le candidat peut retirer sa candidature tant qu'elle n'est pas terminée ; il ne peut jamais se marquer « recruté ».
 */
class ApplicationService
{
    public function apply(JobOffer $job, User $candidate, array $data): Application
    {
        if ($candidate->isStaff()) {
            throw new ApiException('Un compte de l’équipe d’administration ne peut pas postuler. Utilisez un compte personnel.', 'staff_account', 403);
        }

        if ($candidate->isRecruiterAccount()) {
            throw new ApiException('Un compte qui recrute pour une organisation ne postule pas aux offres. Pour chercher un emploi, transférez ou quittez votre rôle de recrutement, puis choisissez le profil Candidat.', 'recruiter_account', 403);
        }

        if (! $job->isOpen()) {
            throw new ApiException('Cette offre n’accepte plus de candidatures.', 'job_closed', 422);
        }

        if ($job->organization->roleOf($candidate) !== null) {
            throw new ApiException('Vous ne pouvez pas postuler à une offre de votre propre organisation.', 'own_organization', 422);
        }

        if ($job->applications()->where('user_id', $candidate->id)->exists()) {
            throw new ApiException('Vous avez déjà postulé à cette offre.', 'already_applied', 409);
        }

        $this->ensureRequiredAnswers($job, $data['answers'] ?? []);

        if (isset($data['resume_id']) && ! $candidate->resumes()->whereKey($data['resume_id'])->exists()) {
            throw new ApiException('Ce CV n’existe pas.', 'not_found', 404);
        }

        try {
            $application = DB::transaction(function () use ($job, $candidate, $data) {
                $application = $job->applications()->create([
                    'user_id' => $candidate->id,
                    'resume_id' => $data['resume_id'] ?? null,
                    'cover_letter' => $data['cover_letter'] ?? null,
                    'answers' => $this->formatAnswers($job, $data['answers'] ?? []),
                ]);
                $application->forceFill(['status_changed_at' => now()])->save();

                $application->history()->create([
                    'from_status' => null,
                    'to_status' => ApplicationStatus::New,
                    'changed_by' => $candidate->id,
                ]);

                // Postuler fait du compte un profil « candidat ».
                if (! $candidate->hasRole(PlatformRole::Candidate->value)) {
                    $candidate->assignRole(PlatformRole::Candidate->value);
                }

                return $application;
            });
        } catch (UniqueConstraintViolationException) {
            throw new ApiException('Vous avez déjà postulé à cette offre.', 'already_applied', 409);
        }

        Notification::send(
            $job->organization->usersWithRole(OrganizationRole::Recruiter),
            new ApplicationReceivedNotification($application->load('jobOffer', 'candidate')),
        );

        return $application;
    }

    public function changeStatus(Application $application, User $recruiter, ApplicationStatus $to, ?string $comment = null, bool $notify = true): Application
    {
        $from = $application->status;

        if ($to === ApplicationStatus::Withdrawn) {
            throw new ApiException('Seul le candidat peut retirer sa candidature.', 'forbidden', 403);
        }

        if ($from === ApplicationStatus::Withdrawn) {
            throw new ApiException('Le candidat a retiré sa candidature.', 'application_withdrawn', 422);
        }

        if ($from === $to) {
            return $application;
        }

        DB::transaction(function () use ($application, $recruiter, $from, $to, $comment) {
            $application->forceFill(['status' => $to, 'status_changed_at' => now()])->save();
            $application->history()->create([
                'from_status' => $from,
                'to_status' => $to,
                'changed_by' => $recruiter->id,
                'comment' => $comment,
            ]);
        });

        if ($notify) {
            $application->loadMissing('candidate', 'jobOffer.organization');
            $application->candidate->notify(new ApplicationStatusChangedNotification($application, $to));
        }

        return $application;
    }

    public function withdraw(Application $application, User $candidate): Application
    {
        if ($application->status->isFinal()) {
            throw new ApiException('Cette candidature est déjà terminée.', 'application_final', 422);
        }

        return DB::transaction(function () use ($application, $candidate) {
            $from = $application->status;
            $application->forceFill([
                'status' => ApplicationStatus::Withdrawn,
                'status_changed_at' => now(),
                'withdrawn_at' => now(),
            ])->save();

            $application->history()->create([
                'from_status' => $from,
                'to_status' => ApplicationStatus::Withdrawn,
                'changed_by' => $candidate->id,
            ]);

            return $application;
        });
    }

    private function ensureRequiredAnswers(JobOffer $job, array $answers): void
    {
        $missing = [];

        foreach ($job->questions ?? [] as $index => $question) {
            if (($question['required'] ?? false) && trim((string) ($answers[$index] ?? '')) === '') {
                $missing["answers.{$index}"] = ['Réponse obligatoire : « '.$question['label'].' ».'];
            }
        }

        if ($missing !== []) {
            throw new ApiException('Répondez aux questions obligatoires.', 'validation_failed', 422, $missing);
        }
    }

    /** Conserve la question avec sa réponse : la question peut changer après coup. */
    private function formatAnswers(JobOffer $job, array $answers): array
    {
        $result = [];

        foreach ($job->questions ?? [] as $index => $question) {
            $answer = trim((string) ($answers[$index] ?? ''));

            if ($answer !== '') {
                $result[] = ['question' => $question['label'], 'answer' => $answer];
            }
        }

        return $result;
    }
}
