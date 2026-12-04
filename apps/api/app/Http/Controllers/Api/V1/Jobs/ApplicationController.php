<?php

namespace App\Http\Controllers\Api\V1\Jobs;

use App\Enums\JobStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\ApplicationResource;
use App\Http\Resources\JobOfferResource;
use App\Http\Responses\ApiResponse;
use App\Models\Application;
use App\Models\JobOffer;
use App\Services\Jobs\ApplicationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Côté candidat : postuler, suivre, retirer ; offres sauvegardées.
 */
class ApplicationController extends Controller
{
    public function __construct(private readonly ApplicationService $service) {}

    public function apply(Request $request, string $job): JsonResponse
    {
        $offer = JobOffer::where('public_id', $job)->with('organization')->firstOrFail();

        $data = $request->validate([
            'resume_id' => ['nullable', 'integer'],
            'cover_letter' => ['nullable', 'string', 'max:5000'],
            'answers' => ['nullable', 'array', 'max:10'],
            'answers.*' => ['nullable', 'string', 'max:2000'],
        ], [], ['cover_letter' => 'lettre de motivation']);

        $application = $this->service->apply($offer, $request->user(), $data);

        return ApiResponse::created(
            new ApplicationResource($application->load(['jobOffer.organization', 'resume', 'history'])),
            'Candidature envoyée. Vous pouvez suivre son avancement dans « Mes candidatures ».',
        );
    }

    public function index(Request $request): JsonResponse
    {
        $applications = $request->user()->applications()
            ->with(['jobOffer' => fn ($q) => $q->withTrashed()->with('organization'), 'resume'])
            ->latest('id')
            ->paginate(20);

        return ApplicationResource::collection($applications)->response();
    }

    public function show(Request $request, Application $application): JsonResponse
    {
        $this->authorize('viewOwn', $application);

        return ApiResponse::success(new ApplicationResource($application->load(['jobOffer' => fn ($q) => $q->withTrashed()->with('organization'), 'resume', 'history'])));
    }

    public function withdraw(Request $request, Application $application): JsonResponse
    {
        $this->authorize('viewOwn', $application);

        $this->service->withdraw($application, $request->user());

        return ApiResponse::success(null, 'Candidature retirée.');
    }

    public function saved(Request $request): JsonResponse
    {
        $jobs = $request->user()->savedJobs()
            ->where('status', JobStatus::Published->value)
            ->with(['organization', 'category', 'commune', 'quartier', 'skills'])
            ->latest('saved_jobs.created_at')
            ->get();

        return ApiResponse::success(JobOfferResource::collection($jobs));
    }

    public function save(Request $request, string $job): JsonResponse
    {
        $offer = JobOffer::open()->where('public_id', $job)->firstOrFail();
        $request->user()->savedJobs()->syncWithoutDetaching([$offer->id]);

        return ApiResponse::success(null, 'Offre sauvegardée.');
    }

    public function unsave(Request $request, string $job): JsonResponse
    {
        $offer = JobOffer::withTrashed()->where('public_id', $job)->firstOrFail();
        $request->user()->savedJobs()->detach($offer->id);

        return ApiResponse::success(null, 'Offre retirée de vos favoris.');
    }
}
