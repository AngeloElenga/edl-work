<?php

namespace App\Services\Jobs;

use App\Enums\ApplicationStatus;
use App\Enums\InterviewRecommendation;
use App\Enums\InterviewStatus;
use App\Enums\InterviewType;
use App\Exceptions\ApiException;
use App\Models\Application;
use App\Models\Interview;
use App\Models\User;
use App\Notifications\InterviewNotification;
use App\Services\Audit\AuditLogger;
use App\Support\SignedToken;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Entretiens (cahier §B.4, §G) :
 * 1. l'entreprise propose 1 à 5 créneaux ;
 * 2. le candidat en choisit un, ou demande d'autres créneaux ;
 * 3. le jour J, le candidat présente un QR code à durée courte, scanné par le recruteur ;
 * 4. le recruteur rédige le compte rendu et l'évaluation.
 */
class InterviewService
{
    /** Le QR n'est délivré qu'autour de l'heure de l'entretien. */
    public const CHECK_IN_BEFORE_MINUTES = 60;

    public const CHECK_IN_AFTER_MINUTES = 60;

    /** Durée de vie d'un QR : une capture d'écran ancienne ne sert à rien. */
    public const QR_TTL_SECONDS = 120;

    public function __construct(
        private readonly ApplicationService $applications,
        private readonly AuditLogger $audit,
    ) {}

    public function propose(Application $application, User $recruiter, array $data): Interview
    {
        if ($application->status->isFinal()) {
            throw new ApiException('Cette candidature est terminée.', 'application_final', 422);
        }

        if ($application->interviews()->get()->contains(fn (Interview $i) => $i->status->isActive())) {
            throw new ApiException('Un entretien est déjà en cours pour cette candidature.', 'interview_exists', 409);
        }

        $this->ensureTypeDetails($data);

        $interview = DB::transaction(function () use ($application, $recruiter, $data) {
            // Les créneaux vont dans leur propre table : on ne les passe pas au modèle.
            $interview = new Interview(\Illuminate\Support\Arr::except($data, ['slots']));
            $interview->forceFill([
                'application_id' => $application->id,
                'organization_id' => $application->jobOffer->organization_id,
                'created_by' => $recruiter->id,
            ])->save();

            $this->replaceSlots($interview, $data['slots']);

            if ($application->status->stage() < ApplicationStatus::InterviewScheduled->stage()) {
                // Le candidat reçoit déjà le message « entretien proposé ».
                $this->applications->changeStatus($application, $recruiter, ApplicationStatus::InterviewScheduled, 'Entretien proposé', notify: false);
            }

            return $interview;
        });

        $this->notify($interview, InterviewNotification::PROPOSED);

        return $interview;
    }

    public function reschedule(Interview $interview, User $recruiter, array $slots): Interview
    {
        $this->ensureActive($interview);

        DB::transaction(function () use ($interview, $slots) {
            $this->replaceSlots($interview, $slots);
            $interview->forceFill([
                'status' => InterviewStatus::Proposed,
                'scheduled_at' => null,
                'confirmed_at' => null,
                'reminder_24h_sent_at' => null,
                'reminder_2h_sent_at' => null,
            ])->save();
        });

        $this->notify($interview, InterviewNotification::PROPOSED);

        return $interview;
    }

    public function confirm(Interview $interview, int $slotId): Interview
    {
        if (! in_array($interview->status, [InterviewStatus::Proposed, InterviewStatus::RescheduleRequested], true)) {
            throw new ApiException('Cet entretien ne peut plus être confirmé.', 'invalid_status', 422);
        }

        $slot = $interview->slots()->whereKey($slotId)->first()
            ?? throw new ApiException('Ce créneau n’existe pas.', 'not_found', 404);

        if ($slot->starts_at->isPast()) {
            throw new ApiException('Ce créneau est déjà passé. Demandez d’autres créneaux.', 'slot_past', 422);
        }

        $interview->forceFill([
            'status' => InterviewStatus::Confirmed,
            'scheduled_at' => $slot->starts_at,
            'confirmed_at' => now(),
            'candidate_message' => null,
        ])->save();

        $this->notify($interview, InterviewNotification::CONFIRMED);

        return $interview;
    }

    public function requestOtherSlots(Interview $interview, string $message): Interview
    {
        if ($interview->status !== InterviewStatus::Proposed) {
            throw new ApiException('Vous ne pouvez demander d’autres créneaux que pour un entretien proposé.', 'invalid_status', 422);
        }

        $interview->forceFill(['status' => InterviewStatus::RescheduleRequested, 'candidate_message' => $message])->save();

        return $interview;
    }

    public function cancel(Interview $interview, User $by, string $reason): Interview
    {
        $this->ensureActive($interview);

        $interview->forceFill([
            'status' => InterviewStatus::Cancelled,
            'cancelled_at' => now(),
            'cancelled_by' => $by->id,
            'cancel_reason' => $reason,
        ])->save();

        if ($by->id !== $interview->application->user_id) {
            $this->notify($interview, InterviewNotification::CANCELLED);
        }

        return $interview;
    }

    /** QR code du candidat : jeton signé, valable 2 minutes, seulement autour de l'heure de l'entretien. */
    public function checkInToken(Interview $interview): array
    {
        if ($interview->status !== InterviewStatus::Confirmed || $interview->checked_in_at !== null) {
            throw new ApiException('Le QR code n’est disponible que pour un entretien confirmé.', 'invalid_status', 422);
        }

        $this->ensureInCheckInWindow($interview);

        return [
            'token' => SignedToken::make(['t' => 'interview_check_in', 'i' => $interview->public_id, 'u' => $interview->application->candidate->public_id], self::QR_TTL_SECONDS),
            'expires_in' => self::QR_TTL_SECONDS,
        ];
    }

    /** Scan par le recruteur : signature, expiration, organisation, horaire, usage unique. */
    public function checkIn(string $token, User $recruiter): Interview
    {
        $payload = SignedToken::read($token);

        if ($payload === null || ($payload['t'] ?? null) !== 'interview_check_in') {
            throw new ApiException('QR code invalide ou expiré. Demandez au candidat de l’actualiser.', 'qr_invalid', 422);
        }

        return DB::transaction(function () use ($payload, $recruiter) {
            $interview = Interview::where('public_id', $payload['i'])->lockForUpdate()->first()
                ?? throw new ApiException('QR code invalide ou expiré.', 'qr_invalid', 422);

            if (! $interview->organization->hasRole($recruiter, \App\Enums\OrganizationRole::Recruiter)) {
                throw new ApiException('Cet entretien n’appartient pas à votre organisation.', 'forbidden', 403);
            }

            if ($interview->application->candidate->public_id !== ($payload['u'] ?? null)) {
                throw new ApiException('QR code invalide ou expiré.', 'qr_invalid', 422);
            }

            if ($interview->checked_in_at !== null) {
                throw new ApiException('Ce candidat a déjà été enregistré à '.$interview->checked_in_at->timezone('Africa/Kinshasa')->format('H\hi').'.', 'already_checked_in', 409);
            }

            if ($interview->status !== InterviewStatus::Confirmed) {
                throw new ApiException('Cet entretien n’est pas confirmé.', 'invalid_status', 422);
            }

            $this->ensureInCheckInWindow($interview);

            $interview->forceFill(['checked_in_at' => now(), 'checked_in_by' => $recruiter->id])->save();
            $this->audit->log('interview.checked_in', $interview, $recruiter, newValues: ['method' => 'qr']);

            return $interview;
        });
    }

    public function complete(Interview $interview, User $recruiter, array $data): Interview
    {
        if (! in_array($interview->status, [InterviewStatus::Confirmed, InterviewStatus::Completed], true)) {
            throw new ApiException('Seul un entretien confirmé peut recevoir un compte rendu.', 'invalid_status', 422);
        }

        if ($interview->scheduled_at->isFuture()) {
            throw new ApiException('L’entretien n’a pas encore eu lieu.', 'interview_not_started', 422);
        }

        DB::transaction(function () use ($interview, $recruiter, $data) {
            $interview->forceFill([
                'status' => InterviewStatus::Completed,
                'completed_at' => $interview->completed_at ?? now(),
                'report' => $data['report'],
                'rating' => $data['rating'],
                'recommendation' => InterviewRecommendation::from($data['recommendation']),
            ])->save();

            $application = $interview->application;

            if ($application->status === ApplicationStatus::InterviewScheduled) {
                $this->applications->changeStatus($application, $recruiter, ApplicationStatus::InterviewDone, 'Compte rendu d’entretien enregistré', notify: false);
            }
        });

        return $interview;
    }

    public function markNoShow(Interview $interview, User $recruiter): Interview
    {
        if ($interview->status !== InterviewStatus::Confirmed || $interview->scheduled_at->isFuture()) {
            throw new ApiException('Seul un entretien confirmé et passé peut être marqué « absent ».', 'invalid_status', 422);
        }

        if ($interview->checked_in_at !== null) {
            throw new ApiException('Le candidat a été enregistré à son arrivée.', 'already_checked_in', 409);
        }

        $interview->forceFill(['status' => InterviewStatus::NoShow])->save();
        $this->audit->log('interview.no_show', $interview, $recruiter);

        return $interview;
    }

    public function notify(Interview $interview, string $event): void
    {
        $interview->loadMissing('application.candidate', 'application.jobOffer', 'organization');
        $interview->application->candidate->notify(new InterviewNotification($interview, $event));
    }

    private function replaceSlots(Interview $interview, array $slots): void
    {
        $interview->slots()->delete();

        foreach (array_unique($slots) as $slot) {
            $interview->slots()->create(['starts_at' => Carbon::parse($slot)->utc()]);
        }
    }

    private function ensureTypeDetails(array $data): void
    {
        $type = InterviewType::from($data['type']);

        if ($type === InterviewType::InPerson && empty($data['location'])) {
            throw new ApiException('Indiquez le lieu de l’entretien.', 'validation_failed', 422, ['location' => ['Le lieu est obligatoire pour un entretien en présentiel.']]);
        }

        if ($type === InterviewType::Video && empty($data['video_link'])) {
            throw new ApiException('Indiquez le lien de la visioconférence.', 'validation_failed', 422, ['video_link' => ['Le lien est obligatoire pour un entretien en visioconférence.']]);
        }
    }

    private function ensureActive(Interview $interview): void
    {
        if (! $interview->status->isActive()) {
            throw new ApiException('Cet entretien est terminé ou annulé.', 'invalid_status', 422);
        }
    }

    private function ensureInCheckInWindow(Interview $interview): void
    {
        $start = $interview->scheduled_at->copy()->subMinutes(self::CHECK_IN_BEFORE_MINUTES);
        $end = $interview->scheduled_at->copy()->addMinutes(self::CHECK_IN_AFTER_MINUTES);

        if (now()->lt($start) || now()->gt($end)) {
            throw new ApiException(
                'Le check-in est possible d’une heure avant à une heure après le début de l’entretien.',
                'check_in_window',
                422,
            );
        }
    }
}
