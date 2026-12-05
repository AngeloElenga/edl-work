<?php

namespace App\Http\Controllers\Api\V1\Jobs;

use App\Enums\ContractType;
use App\Enums\Currency;
use App\Enums\EducationLevel;
use App\Enums\WorkplaceType;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Services\Matching\MatchingService;
use App\Http\Resources\JobOfferResource;
use App\Http\Responses\ApiResponse;
use App\Models\JobCategory;
use App\Models\JobOffer;
use App\Services\Features\Features;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Recherche publique des offres (cahier §B, §H) : mots-clés, filtres, commune et rayon GPS.
 */
class JobController extends Controller
{
    public function index(Request $request, Features $features): JsonResponse
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer'],
            'contract_type' => ['nullable', Rule::enum(ContractType::class)],
            'workplace_type' => ['nullable', Rule::enum(WorkplaceType::class)],
            'education_level' => ['nullable', Rule::enum(EducationLevel::class)],
            'province_id' => ['nullable', 'integer'],
            'city_id' => ['nullable', 'integer'],
            'commune_id' => ['nullable', 'integer'],
            'organization' => ['nullable', 'string', 'max:170'],
            'salary_min' => ['nullable', 'integer', 'min:0'],
            'currency' => ['nullable', 'required_with:salary_min', Rule::enum(Currency::class)],
            'lat' => ['nullable', 'numeric', 'between:-90,90', 'required_with:lng,radius_km'],
            'lng' => ['nullable', 'numeric', 'between:-180,180', 'required_with:lat'],
            'radius_km' => ['nullable', 'numeric', 'min:0.5', 'max:100'],
            'sort' => ['nullable', Rule::in(['recent', 'distance', 'deadline'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $near = $request->filled('lat');

        if ($near && ! $features->enabled('geo_radius_search', $request->user('sanctum'))) {
            throw new ApiException('La recherche autour de moi n’est pas disponible pour le moment.', 'feature_disabled', 403);
        }

        $query = JobOffer::query()
            ->open()
            ->with(['organization', 'category', 'city', 'commune', 'quartier', 'skills'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.addcslashes($request->string('q')->toString(), '%_').'%';
                $query->where(fn ($q) => $q->where('title', 'like', $term)->orWhere('description', 'like', $term));
            })
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->integer('category_id')))
            ->when($request->filled('contract_type'), fn ($q) => $q->where('contract_type', $request->string('contract_type')))
            ->when($request->filled('workplace_type'), fn ($q) => $q->where('workplace_type', $request->string('workplace_type')))
            ->when($request->filled('education_level'), fn ($q) => $q->where('education_level', $request->string('education_level')))
            // Une ville ou une province : les postes en télétravail restent proposés, ils sont accessibles de partout.
            ->when($request->filled('city_id'), fn ($q) => $q->where(fn ($w) => $w
                ->where('city_id', $request->integer('city_id'))
                ->orWhere('workplace_type', WorkplaceType::Remote->value)))
            ->when($request->filled('province_id') && ! $request->filled('city_id'), fn ($q) => $q->where(fn ($w) => $w
                ->whereHas('city', fn ($c) => $c->where('province_id', $request->integer('province_id')))
                ->orWhere('workplace_type', WorkplaceType::Remote->value)))
            ->when($request->filled('commune_id'), fn ($q) => $q->where('commune_id', $request->integer('commune_id')))
            ->when($request->filled('organization'), fn ($q) => $q->whereHas('organization', fn ($o) => $o->where('slug', $request->string('organization'))))
            ->when($request->filled('salary_min'), fn ($q) => $q
                ->where('salary_currency', $request->string('currency'))
                ->where('salary_visible', true)
                ->where(fn ($s) => $s->where('salary_max', '>=', $request->integer('salary_min'))->orWhere('salary_min', '>=', $request->integer('salary_min'))));

        if ($near) {
            $lat = (float) $request->input('lat');
            $lng = (float) $request->input('lng');
            $radius = (float) $request->input('radius_km', 10);

            // Distance à vol d'oiseau (formule de Haversine), en kilomètres.
            $distance = '(6371 * acos(least(1, cos(radians(?)) * cos(radians(latitude)) * cos(radians(longitude) - radians(?)) + sin(radians(?)) * sin(radians(latitude)))))';

            $query->whereNotNull('latitude')
                ->select('job_offers.*')
                ->selectRaw("{$distance} as distance_km", [$lat, $lng, $lat])
                ->whereRaw("{$distance} <= ?", [$lat, $lng, $lat, $radius]);
        }

        match ($request->input('sort', $near ? 'distance' : 'recent')) {
            'distance' => $near ? $query->orderBy('distance_km') : $query->latest('published_at'),
            'deadline' => $query->orderByRaw('application_deadline is null')->orderBy('application_deadline'),
            default => $query->latest('published_at'),
        };

        return JobOfferResource::collection($query->paginate($request->integer('per_page', 20)))->response();
    }

    public function show(Request $request, string $slug): JsonResponse
    {
        $job = JobOffer::query()
            ->open()
            ->where('slug', $slug)
            ->with(['organization', 'category', 'city', 'commune', 'quartier', 'skills'])
            ->firstOrFail();

        $job->increment('views_count');

        $user = $request->user('sanctum');
        $extra = $user ? [
            'saved' => $user->savedJobs()->whereKey($job->id)->exists(),
            'applied' => $job->applications()->where('user_id', $user->id)->exists(),
            // Raison pour laquelle ce compte ne peut pas postuler (null : il peut). Laravel la revérifie à l'envoi.
            'apply_blocked' => match (true) {
                $user->isStaff() => 'staff_account',
                $job->organization->roleOf($user) !== null => 'own_organization',
                $user->isRecruiterAccount() => 'recruiter_account',
                default => null,
            },
        ] : [];

        // Correspondance avec son propre profil (pas pour l'équipe d'administration).
        $features = app(Features::class);
        if ($user && $user->canSeekJobs() && $features->enabled('ai_matching', $user)) {
            $user->load(['profile', 'skills', 'experiences', 'educations']);
            $extra['match'] = app(MatchingService::class)->match($user, $job, $features->enabled('geo_travel_time', $user));
        }

        return ApiResponse::success([...(new JobOfferResource($job))->resolve($request), ...$extra]);
    }

    public function categories(): JsonResponse
    {
        return ApiResponse::success(JobCategory::orderBy('name')->get(['id', 'name', 'slug']));
    }
}
