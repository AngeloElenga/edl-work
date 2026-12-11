<?php

namespace App\Http\Controllers\Api\V1\Marketplace;

use App\Enums\Currency;
use App\Enums\MissionBudgetType;
use App\Enums\MissionWorkplace;
use App\Enums\ProviderAvailability;
use App\Enums\QuoteStatus;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Resources\Marketplace\CategoryResource;
use App\Http\Resources\Marketplace\MissionCardResource;
use App\Http\Resources\Marketplace\MissionResource;
use App\Http\Resources\Marketplace\ProviderCardResource;
use App\Http\Resources\Marketplace\ProviderProfileResource;
use App\Http\Resources\Marketplace\ReviewResource;
use App\Http\Responses\ApiResponse;
use App\Models\Mission;
use App\Models\MissionAttachment;
use App\Models\ProviderProfile;
use App\Models\ServiceCategory;
use App\Models\ServiceReview;
use App\Models\User;
use App\Services\Features\Features;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Partie publique du module Services : catégories, missions ouvertes, annuaire des prestataires (cahier §C.1–C.2). */
class CatalogController extends Controller
{
    public const CARD_RELATIONS = ['category', 'city', 'commune', 'skills', 'organization', 'client.profile'];

    public function categories(): JsonResponse
    {
        $categories = ServiceCategory::where('is_active', true)
            ->withCount(['missions as open_missions_count' => fn ($q) => $q->listed()])
            ->orderBy('position')->orderBy('name')->get();

        $providers = \Illuminate\Support\Facades\DB::table('provider_service_category')
            ->join('provider_profiles', 'provider_profiles.id', '=', 'provider_service_category.provider_profile_id')
            ->where('provider_profiles.is_listed', true)
            ->selectRaw('service_category_id, count(*) as total')
            ->groupBy('service_category_id')
            ->pluck('total', 'service_category_id');

        $categories->each(fn ($category) => $category->providers_count = (int) ($providers[$category->id] ?? 0));

        return ApiResponse::success(CategoryResource::collection($categories));
    }

    public function missions(Request $request, Features $features): JsonResponse
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer'],
            'city_id' => ['nullable', 'integer'],
            'commune_id' => ['nullable', 'integer'],
            'workplace' => ['nullable', Rule::enum(MissionWorkplace::class)],
            'budget_type' => ['nullable', Rule::enum(MissionBudgetType::class)],
            'budget_min' => ['nullable', 'integer', 'min:0'],
            'currency' => ['nullable', 'required_with:budget_min', Rule::enum(Currency::class)],
            'urgent' => ['nullable', 'boolean'],
            'lat' => ['nullable', 'numeric', 'between:-90,90', 'required_with:lng,radius_km'],
            'lng' => ['nullable', 'numeric', 'between:-180,180', 'required_with:lat'],
            'radius_km' => ['nullable', 'numeric', 'min:0.5', 'max:100'],
            'sort' => ['nullable', Rule::in(['recent', 'deadline', 'budget', 'distance'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $near = $request->filled('lat');
        if ($near && ! $features->enabled('geo_radius_search', $request->user('sanctum'))) {
            throw new ApiException('La recherche autour de moi n’est pas disponible pour le moment.', 'feature_disabled', 403);
        }

        $query = Mission::listed()
            ->with(self::CARD_RELATIONS)
            ->withCount(['quotes' => fn ($q) => $q->whereIn('status', [QuoteStatus::Submitted->value, QuoteStatus::Accepted->value])])
            ->when($request->filled('q'), function (Builder $query) use ($request) {
                $term = '%'.addcslashes($request->string('q')->toString(), '%_').'%';
                $query->where(fn ($q) => $q->where('title', 'like', $term)->orWhere('description', 'like', $term)->orWhere('reference', $request->string('q')->upper()->toString()));
            })
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->integer('category_id')))
            // Une ville : les missions à distance restent proposées, elles se réalisent de partout.
            ->when($request->filled('city_id'), fn ($q) => $q->where(fn ($w) => $w->where('city_id', $request->integer('city_id'))->orWhere('workplace', MissionWorkplace::Remote->value)))
            ->when($request->filled('commune_id'), fn ($q) => $q->where('commune_id', $request->integer('commune_id')))
            ->when($request->filled('workplace'), fn ($q) => $q->where('workplace', $request->string('workplace')))
            ->when($request->filled('budget_type'), fn ($q) => $q->where('budget_type', $request->string('budget_type')))
            ->when($request->filled('budget_min'), fn ($q) => $q->where('currency', $request->string('currency'))
                ->where(fn ($b) => $b->where('budget_max', '>=', $request->integer('budget_min'))->orWhere('budget_min', '>=', $request->integer('budget_min'))))
            ->when($request->boolean('urgent'), fn ($q) => $q->where('is_urgent', true));

        if ($near) {
            $lat = (float) $request->input('lat');
            $lng = (float) $request->input('lng');
            $radius = (float) $request->input('radius_km', 10);
            $distance = '(6371 * acos(least(1, cos(radians(?)) * cos(radians(latitude)) * cos(radians(longitude) - radians(?)) + sin(radians(?)) * sin(radians(latitude)))))';

            $query->whereNotNull('latitude')
                ->select('missions.*')
                ->selectRaw("{$distance} as distance_km", [$lat, $lng, $lat])
                ->whereRaw("{$distance} <= ?", [$lat, $lng, $lat, $radius]);
        }

        match ($request->input('sort', $near ? 'distance' : 'recent')) {
            'distance' => $near ? $query->orderBy('distance_km') : $query->latest('published_at'),
            'deadline' => $query->orderByRaw('quotes_until is null')->orderBy('quotes_until'),
            'budget' => $query->orderByRaw('coalesce(budget_max, budget_min) is null')->orderByDesc(\Illuminate\Support\Facades\DB::raw('coalesce(budget_max, budget_min)')),
            default => $query->orderByDesc('is_urgent')->latest('published_at'),
        };

        return MissionCardResource::collection($query->paginate($request->integer('per_page', 20)))->response();
    }

    public function mission(Request $request, string $mission): JsonResponse
    {
        $id = $mission;
        $mission = Mission::where(fn ($q) => $q->where('public_id', $id)->orWhere('slug', $id))
            ->with([...self::CARD_RELATIONS, 'quartier', 'attachments'])
            ->withCount(['quotes' => fn ($q) => $q->whereIn('status', [QuoteStatus::Submitted->value, QuoteStatus::Accepted->value])])
            ->first() ?? throw new ApiException('Mission introuvable.', 'not_found', 404);

        $user = $request->user('sanctum');
        $owner = $mission->isManagedBy($user);
        $invited = $user !== null && $mission->invitations()->where('provider_id', $user->id)->exists();

        // Visible : publiée publique, ou pour son client, ses invités et les prestataires qui ont répondu.
        $quote = $user ? $mission->quotes()->where('provider_id', $user->id)->first() : null;
        $public = in_array($mission->status->value, ['open', 'closed', 'awarded', 'completed'], true) && $mission->visibility === 'public';
        if (! $owner && ! $invited && $quote === null && ! ($public && $mission->status->value === 'open')) {
            throw new ApiException('Mission introuvable ou plus disponible.', 'not_found', 404);
        }

        if (! $owner) {
            $mission->increment('views_count');
        }

        return ApiResponse::success((new MissionResource($mission))->withViewer($user ? [
            'owner' => $owner,
            'invited' => $invited,
            'quote' => $quote ? ['id' => $quote->public_id, 'status' => $quote->status->value, 'status_label' => $quote->status->label()] : null,
            'quote_blocked' => $this->quoteBlocked($mission, $user, $owner, $invited),
        ] : null));
    }

    /** Pièce jointe d'une mission : client, prestataires (profil Prestataire) et invités. */
    public function attachment(Request $request, string $mission, MissionAttachment $attachment): StreamedResponse
    {
        $mission = Mission::where('public_id', $mission)->firstOrFail();
        $user = $request->user();

        abort_unless((int) $attachment->mission_id === (int) $mission->id, 404);
        abort_unless($mission->isManagedBy($user) || $user->provides(), 403, 'Les pièces jointes sont réservées aux prestataires.');

        if (! Storage::disk('local')->exists($attachment->path)) {
            throw new ApiException('Document introuvable.', 'not_found', 404);
        }

        return Storage::disk('local')->download($attachment->path, $attachment->name, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function providers(Request $request): JsonResponse
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer'],
            'city_id' => ['nullable', 'integer'],
            'commune_id' => ['nullable', 'integer'],
            'availability' => ['nullable', Rule::enum(ProviderAvailability::class)],
            'remote' => ['nullable', 'boolean'],
            'min_rating' => ['nullable', 'numeric', 'min:1', 'max:5'],
            'sort' => ['nullable', Rule::in(['rating', 'experience', 'recent'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $query = ProviderProfile::listed()
            ->with(['user.profile', 'user.skills', 'categories', 'city', 'commune'])
            ->when($request->filled('q'), function (Builder $query) use ($request) {
                $term = '%'.addcslashes($request->string('q')->toString(), '%_').'%';
                $query->where(fn ($q) => $q->where('headline', 'like', $term)->orWhere('bio', 'like', $term)
                    ->orWhereHas('user', fn ($u) => $u->where('first_name', 'like', $term)->orWhere('last_name', 'like', $term)->orWhere('edl_id', strtoupper($request->string('q')->toString())))
                    ->orWhereHas('user.skills', fn ($s) => $s->where('name', 'like', $term)));
            })
            ->when($request->filled('category_id'), fn ($q) => $q->whereHas('categories', fn ($c) => $c->whereKey($request->integer('category_id'))))
            ->when($request->filled('city_id'), fn ($q) => $q->where(fn ($w) => $w->where('city_id', $request->integer('city_id'))->orWhere('works_remotely', true)))
            ->when($request->filled('commune_id'), fn ($q) => $q->where('commune_id', $request->integer('commune_id')))
            ->when($request->filled('availability'), fn ($q) => $q->where('availability', $request->string('availability')))
            ->when($request->boolean('remote'), fn ($q) => $q->where('works_remotely', true))
            ->when($request->filled('min_rating'), fn ($q) => $q->where('rating_avg', '>=', (float) $request->input('min_rating')));

        match ($request->input('sort', 'rating')) {
            'experience' => $query->orderByDesc('completed_contracts')->orderByDesc('years_experience'),
            'recent' => $query->latest('id'),
            default => $query->orderByRaw('rating_avg is null')->orderByDesc('rating_avg')->orderByDesc('completed_contracts'),
        };

        return ProviderCardResource::collection($query->paginate($request->integer('per_page', 20)))->response();
    }

    public function provider(string $edlId): JsonResponse
    {
        $profile = $this->findProvider($edlId);
        $profile->load(['user.profile', 'user.skills', 'categories', 'city', 'commune', 'portfolio']);

        return ApiResponse::success(new ProviderProfileResource($profile));
    }

    public function providerReviews(string $edlId): JsonResponse
    {
        $profile = $this->findProvider($edlId);
        $reviews = ServiceReview::where('subject_id', $profile->user_id)->where('subject_role', 'provider')->visible()
            ->with(['author', 'contract'])->latest('published_at')->paginate(10);

        return ReviewResource::collection($reviews)->response();
    }

    private function findProvider(string $edlId): ProviderProfile
    {
        $user = User::where('edl_id', strtoupper($edlId))->where('status', 'active')->first();
        $profile = $user?->providerProfile;

        if ($profile === null || ! $profile->is_listed || ! $user->provides()) {
            throw new ApiException('Prestataire introuvable.', 'not_found', 404);
        }

        return $profile;
    }

    /** Raison pour laquelle ce visiteur ne peut pas proposer de devis (null : il peut). Laravel revérifie à l'envoi. */
    private function quoteBlocked(Mission $mission, User $user, bool $owner, bool $invited): ?string
    {
        return match (true) {
            $user->isStaff() => 'staff_account',
            $owner || $mission->isOwnFor($user) => 'own_mission',
            ! $mission->acceptsQuotes() => 'mission_closed',
            $mission->visibility === 'invited' && ! $invited => 'not_invited',
            ! $user->provides() => 'not_a_provider',
            $user->providerProfile === null => 'provider_profile_missing',
            default => null,
        };
    }
}
