<?php

namespace App\Services\Organizations;

use App\Enums\OrganizationDocumentType;
use App\Enums\RegistrationType;
use App\Enums\VerificationLevel;
use App\Enums\VerificationStatus;
use App\Exceptions\ApiException;
use App\Models\Organization;
use App\Models\OrganizationDocument;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Enums\OrganizationRole;
use App\Notifications\OrganizationVerificationNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Vérification des organisations (cahier §2.3 niveau 5, §A.4).
 *
 * - « Entreprise immatriculée vérifiée » : RCCM et ID NAT fournis et contrôlés.
 * - « Activité vérifiée » : pour les indépendants et petites structures non immatriculées,
 *   sur preuve d'activité. Jamais présentée comme une immatriculation légale.
 */
class VerificationService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function request(Organization $organization, User $by): Organization
    {
        if ($organization->verification_status === VerificationStatus::Pending) {
            throw new ApiException('Une demande de vérification est déjà en cours.', 'verification_pending', 409);
        }

        $level = $this->levelFor($organization);
        $types = $organization->documents()
            ->where('status', '!=', OrganizationDocument::STATUS_REJECTED)
            ->pluck('type')
            ->map(fn ($type) => $type instanceof OrganizationDocumentType ? $type : OrganizationDocumentType::from($type));

        $missing = collect($level->requiredDocuments())->reject(fn ($type) => $types->contains($type));

        if ($missing->isNotEmpty()) {
            throw new ApiException(
                'Justificatifs manquants : '.$missing->map->label()->implode(', ').'.',
                'documents_missing',
                422,
                ['documents' => $missing->map(fn ($type) => $type->value)->values()->all()],
            );
        }

        if ($types->isEmpty()) {
            throw new ApiException('Ajoutez au moins une preuve d’activité avant de demander la vérification.', 'documents_missing', 422);
        }

        if ($level === VerificationLevel::Registered && (! $organization->rccm || ! $organization->id_nat)) {
            throw new ApiException('Renseignez le numéro RCCM et l’ID NAT dans le profil de l’organisation.', 'legal_ids_missing', 422);
        }

        $organization->forceFill([
            'verification_status' => VerificationStatus::Pending,
            'verification_level' => $level,
            'verification_requested_at' => now(),
            'verification_note' => null,
        ])->save();

        $this->audit->log('organization.verification_requested', $organization, $by, newValues: ['level' => $level->value]);

        return $organization;
    }

    public function approve(Organization $organization, User $agent, ?string $note = null): Organization
    {
        $this->ensurePending($organization);

        DB::transaction(function () use ($organization, $agent, $note) {
            $organization->documents()->where('status', OrganizationDocument::STATUS_PENDING)->update([
                'status' => OrganizationDocument::STATUS_ACCEPTED,
                'reviewed_by' => $agent->id,
                'reviewed_at' => now(),
            ]);

            $organization->forceFill([
                'verification_status' => VerificationStatus::Verified,
                'verified_at' => now(),
                'verified_by' => $agent->id,
                'verification_note' => $note,
            ])->save();
        });

        $this->audit->log('organization.verified', $organization, $agent, newValues: ['level' => $organization->verification_level?->value], reason: $note);
        Notification::send($organization->usersWithRole(OrganizationRole::Admin), new OrganizationVerificationNotification($organization, true));

        return $organization;
    }

    public function reject(Organization $organization, User $agent, string $reason): Organization
    {
        $this->ensurePending($organization);

        $organization->forceFill([
            'verification_status' => VerificationStatus::Rejected,
            'verification_note' => $reason,
        ])->save();

        $this->audit->log('organization.verification_rejected', $organization, $agent, reason: $reason);
        Notification::send($organization->usersWithRole(OrganizationRole::Admin), new OrganizationVerificationNotification($organization, false));

        return $organization;
    }

    /** Des informations légales modifiées font perdre la vérification. */
    public function invalidateIfLegalDataChanged(Organization $organization, User $by): void
    {
        if ($organization->isVerified() && $organization->wasChanged(['name', 'legal_name', 'rccm', 'id_nat', 'nif', 'registration_type'])) {
            $organization->forceFill([
                'verification_status' => VerificationStatus::Unverified,
                'verification_level' => null,
                'verified_at' => null,
                'verified_by' => null,
            ])->save();

            $this->audit->log('organization.verification_reset', $organization, $by, reason: 'Informations légales modifiées');
        }
    }

    private function levelFor(Organization $organization): VerificationLevel
    {
        return $organization->registration_type === RegistrationType::Registered
            ? VerificationLevel::Registered
            : VerificationLevel::Activity;
    }

    private function ensurePending(Organization $organization): void
    {
        if ($organization->verification_status !== VerificationStatus::Pending) {
            throw new ApiException('Aucune demande de vérification en attente pour cette organisation.', 'verification_not_pending', 422);
        }
    }
}
