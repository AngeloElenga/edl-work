<?php

namespace App\Http\Controllers\Api\V1\Jobs;

use App\Enums\ConsentType;
use App\Enums\PlatformRole;
use App\Enums\UserStatus;
use App\Enums\Visibility;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Resources\JobOfferResource;
use App\Http\Responses\ApiResponse;
use App\Models\JobOffer;
use App\Models\User;
use App\Services\Features\Features;
use App\Services\Matching\MatchingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Suggestions (cahier §5.4) : offres pour le candidat, candidats pour le recruteur.
 * Chaque suggestion montre ses critères. Ce sont des pistes : personne n'est écarté automatiquement.
 */
class SuggestionController extends Controller
{
    private const MAX_SCANNED = 300;

    public function __construct(private readonly MatchingService $matching, private readonly Features $features) {}

    /** Offres ouvertes les plus proches du profil du candidat. */
    public function jobs(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user->isStaff()) {
            throw new ApiException('Les comptes de l’équipe d’administration n’ont pas de suggestions d’offres.', 'staff_account', 403);
        }

        // Un compte qui recrute ne cherche pas d'emploi.
        if ($user->isRecruiterAccount()) {
            return ApiResponse::success([]);
        }

        $user->load(['profile', 'skills', 'experiences', 'educations']);
        $travel = $this->features->enabled('geo_travel_time', $user);

        $jobs = JobOffer::query()
            ->open()
            ->whereDoesntHave('applications', fn ($q) => $q->where('user_id', $user->id))
            ->whereDoesntHave('organization.memberships', fn ($q) => $q->where('user_id', $user->id))
            ->with(['organization', 'category', 'city', 'commune', 'quartier', 'skills'])
            ->latest('published_at')
            ->limit(self::MAX_SCANNED)
            ->get();

        $items = $jobs
            ->map(fn (JobOffer $job) => ['job' => $job, 'match' => $this->matching->match($user, $job, $travel)])
            ->sortByDesc(fn (array $item) => $item['match']['score'])
            ->take(10)
            ->map(fn (array $item) => ['job' => (new JobOfferResource($item['job']))->resolve($request), 'match' => $item['match']])
            ->values();

        return ApiResponse::success($items);
    }

    /**
     * Candidats qui ont accepté d'être proposés aux recruteurs (consentement « profile_discovery »)
     * et dont le profil n'est pas privé.
     */
    public function candidates(Request $request, JobOffer $job): JsonResponse
    {
        $this->authorize('manage', $job);
        $job->loadMissing('skills');

        $consenting = DB::table('consents as c')
            ->where('c.type', ConsentType::ProfileDiscovery->value)
            ->where('c.granted', true)
            ->whereRaw('c.id = (select max(c2.id) from consents c2 where c2.user_id = c.user_id and c2.type = c.type)')
            ->select('c.user_id');

        $users = User::query()
            ->whereIn('id', $consenting)
            ->where('status', UserStatus::Active->value)
            ->role(PlatformRole::Candidate->value)
            ->whereDoesntHave('applications', fn ($q) => $q->where('job_offer_id', $job->id))
            ->whereDoesntHave('organizations', fn ($q) => $q->whereKey($job->organization_id))
            ->with(['profile.city', 'profile.commune', 'skills', 'experiences', 'educations', 'roles'])
            ->latest('last_login_at')
            ->limit(self::MAX_SCANNED)
            ->get()
            ->reject(fn (User $user) => $user->isStaff() || ($user->profile?->visibilityFor('profile') ?? Visibility::Public) === Visibility::Private);

        $travel = $this->features->enabled('geo_travel_time', $request->user());

        $items = $users
            ->map(fn (User $user) => ['user' => $user, 'match' => $this->matching->match($user, $job, $travel)])
            ->sortByDesc(fn (array $item) => $item['match']['score'])
            ->take(20)
            ->map(fn (array $item) => [
                'candidate' => [
                    'edl_id' => $item['user']->edl_id,
                    'full_name' => $item['user']->full_name,
                    'headline' => $item['user']->profile?->headline,
                    'avatar_url' => $item['user']->profile?->avatarUrl(),
                    'city' => $item['user']->profile?->city?->name ?? $item['user']->profile?->locality,
                    'commune' => $item['user']->profile?->commune?->name,
                    'availability' => $item['user']->profile?->availability?->label(),
                    'skills' => $item['user']->skills->pluck('name')->take(8)->values(),
                ],
                'match' => $item['match'],
            ])
            ->values();

        return ApiResponse::success($items);
    }
}
