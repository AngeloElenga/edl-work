<?php

namespace App\Services\Marketplace;

use App\Enums\MissionStatus;
use App\Enums\OrganizationRole;
use App\Exceptions\ApiException;
use App\Models\Mission;
use App\Models\MissionAttachment;
use App\Models\Organization;
use App\Models\Skill;
use App\Models\User;
use App\Notifications\ServiceNotification;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Missions (cahier §C.2) : brouillon, publication, invitations, clôture des devis, annulation.
 * La modération examine chaque mission publiée (signal pour un humain, jamais de suspension automatique).
 */
class MissionService
{
    public const MAX_ATTACHMENTS = 5;

    public function __construct(
        private readonly AuditLogger $audit,
        private readonly MissionReviewService $review,
    ) {}

    public function create(User $client, array $data, ?Organization $organization = null): Mission
    {
        $this->ensureCanHire($client);

        if ($organization !== null) {
            if (! $organization->isActive() || ! $organization->hasRole($client, OrganizationRole::Recruiter)) {
                throw new ApiException('Vous ne pouvez pas publier de mission pour cette organisation.', 'forbidden', 403);
            }
        }

        return DB::transaction(function () use ($client, $data, $organization) {
            $mission = new Mission(Arr::except($data, ['skills', 'organization_id']));
            $mission->client_id = $client->id;
            $mission->organization_id = $organization?->id;
            $mission->save();
            $this->syncSkills($mission, $data['skills'] ?? null);

            return $mission;
        });
    }

    public function update(Mission $mission, array $data): Mission
    {
        if (! in_array($mission->status, [MissionStatus::Draft, MissionStatus::Open, MissionStatus::Closed], true)) {
            throw new ApiException('Une mission attribuée, terminée ou annulée ne se modifie plus.', 'invalid_status', 422);
        }

        // Une fois des devis reçus, le budget et la devise ne changent plus : les propositions restent comparables.
        if ($mission->quotes()->exists() && (isset($data['currency']) && $data['currency'] !== $mission->currency->value)) {
            throw new ApiException('Des devis ont déjà été reçus : la devise ne peut plus changer.', 'quotes_received', 422);
        }

        DB::transaction(function () use ($mission, $data) {
            $mission->fill(Arr::except($data, ['skills', 'organization_id']))->save();
            $this->syncSkills($mission, $data['skills'] ?? null);
        });

        if ($mission->status === MissionStatus::Open) {
            $this->review->review($mission);
        }

        return $mission;
    }

    public function publish(Mission $mission, User $by): Mission
    {
        if (! in_array($mission->status, [MissionStatus::Draft, MissionStatus::Closed], true)) {
            throw new ApiException('Seul un brouillon ou une mission close peut être publiée.', 'invalid_status', 422);
        }

        $this->ensureComplete($mission);

        $mission->forceFill(['status' => MissionStatus::Open, 'published_at' => $mission->published_at ?? now()])->save();
        $this->review->review($mission);
        $this->audit->log('mission.published', $mission, $by);

        return $mission;
    }

    /** Ne plus recevoir de devis, sans annuler : le client compare ceux reçus. */
    public function close(Mission $mission, User $by): Mission
    {
        if ($mission->status !== MissionStatus::Open) {
            throw new ApiException('Seule une mission ouverte peut être close.', 'invalid_status', 422);
        }

        $mission->forceFill(['status' => MissionStatus::Closed])->save();
        $this->audit->log('mission.closed', $mission, $by);

        return $mission;
    }

    public function cancel(Mission $mission, User $by, ?string $reason): Mission
    {
        if (! in_array($mission->status, [MissionStatus::Draft, MissionStatus::Open, MissionStatus::Closed], true)) {
            throw new ApiException('Une mission attribuée s’arrête en annulant son contrat.', 'invalid_status', 422);
        }

        DB::transaction(function () use ($mission, $by, $reason) {
            $mission->forceFill(['status' => MissionStatus::Cancelled, 'cancelled_at' => now(), 'cancel_reason' => $reason])->save();

            // Les prestataires qui avaient répondu sont prévenus.
            $mission->quotes()->where('status', 'submitted')->with('provider')->get()->each(function ($quote) use ($reason) {
                $quote->forceFill(['status' => 'rejected', 'decided_at' => now(), 'decision_reason' => 'Mission annulée par le client'])->save();
                $quote->provider?->notify(new ServiceNotification(ServiceNotification::QUOTE_REJECTED, $quote, 'la mission a été annulée'.($reason ? ' ('.$reason.')' : '')));
            });

            $this->audit->log('mission.cancelled', $mission, $by, newValues: ['reason' => $reason]);
        });

        return $mission;
    }

    public function delete(Mission $mission, User $by): void
    {
        if ($mission->status !== MissionStatus::Draft) {
            throw new ApiException('Seul un brouillon se supprime. Annulez la mission à la place.', 'invalid_status', 422);
        }

        foreach ($mission->attachments as $attachment) {
            Storage::disk('local')->delete($attachment->path);
        }
        $mission->delete();
        $this->audit->log('mission.deleted', $mission, $by);
    }

    public function attach(Mission $mission, UploadedFile $file): MissionAttachment
    {
        if ($mission->attachments()->count() >= self::MAX_ATTACHMENTS) {
            throw new ApiException('Cinq pièces jointes au plus par mission.', 'too_many_files', 422);
        }

        $path = $file->storeAs('missions/'.$mission->public_id, Str::random(40).'.'.$file->extension(), 'local');

        return $mission->attachments()->create([
            'path' => $path,
            'name' => Str::limit($file->getClientOriginalName(), 190, ''),
            'size' => (int) $file->getSize(),
        ]);
    }

    public function detach(MissionAttachment $attachment): void
    {
        Storage::disk('local')->delete($attachment->path);
        $attachment->delete();
    }

    /** Invite un prestataire (par son EDL-ID) à proposer un devis. */
    public function invite(Mission $mission, User $provider, User $by): void
    {
        if (! in_array($mission->status, [MissionStatus::Open, MissionStatus::Draft], true)) {
            throw new ApiException('On invite des prestataires sur une mission ouverte.', 'invalid_status', 422);
        }

        if (! $provider->provides() || $provider->providerProfile === null || ! $provider->isActive()) {
            throw new ApiException('Ce compte ne propose pas de services sur la plateforme.', 'not_a_provider', 422);
        }

        if ($mission->isOwnFor($provider)) {
            throw new ApiException('Cette personne fait partie de votre organisation.', 'own_mission', 422);
        }

        if ($mission->invitations()->count() >= 30) {
            throw new ApiException('Trente invitations au plus par mission.', 'too_many_invitations', 422);
        }

        $invitation = $mission->invitations()->firstOrCreate(['provider_id' => $provider->id], ['invited_by' => $by->id]);

        if ($invitation->wasRecentlyCreated && $mission->status === MissionStatus::Open) {
            $provider->notify(new ServiceNotification(ServiceNotification::INVITED, $mission));
        }
    }

    /** Un client doit avoir au moins une coordonnée vérifiée : les prestataires se déplacent et engagent du temps. */
    public function ensureCanHire(User $user): void
    {
        if ($user->isStaff()) {
            throw new ApiException('Un compte de l’équipe d’administration ne publie pas de mission. Utilisez un compte personnel.', 'staff_account', 403);
        }

        if ($user->phone_verified_at === null && $user->email_verified_at === null) {
            throw new ApiException('Vérifiez votre téléphone ou votre e-mail avant de publier une mission.', 'contact_unverified', 403);
        }
    }

    private function ensureComplete(Mission $mission): void
    {
        $errors = [];

        if ($mission->category_id === null) {
            $errors['category_id'] = ['Choisissez la catégorie de la mission.'];
        }

        if (mb_strlen(trim($mission->description)) < 50) {
            $errors['description'] = ['Décrivez la mission en 50 caractères au moins : les prestataires chiffrent mieux un besoin clair.'];
        }

        if ($mission->workplace->value !== 'remote' && $mission->city_id === null && $mission->locality === null) {
            $errors['city_id'] = ['Indiquez la ville où se déroule la mission.'];
        }

        if ($mission->deadline_on !== null && $mission->deadline_on->isPast()) {
            $errors['deadline_on'] = ['La date de fin souhaitée est passée.'];
        }

        if ($mission->quotes_until !== null && $mission->quotes_until->endOfDay()->isPast()) {
            $errors['quotes_until'] = ['La date limite des devis est passée.'];
        }

        if ($errors !== []) {
            throw new ApiException('La mission n’est pas prête à être publiée.', 'validation_failed', 422, $errors);
        }
    }

    private function syncSkills(Mission $mission, ?array $skills): void
    {
        if ($skills === null) {
            return;
        }

        $mission->skills()->sync(collect($skills)->map(fn (string $name) => Skill::findOrCreateByName($name)->id)->unique()->take(15)->values());
    }
}
