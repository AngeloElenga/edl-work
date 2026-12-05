<?php

namespace App\Http\Controllers\Api\V1\Jobs;

use App\Enums\ApplicationStatus;
use App\Http\Controllers\Controller;
use App\Services\Features\Features;
use App\Services\Matching\MatchingService;
use App\Http\Resources\ApplicationReviewResource;
use App\Http\Responses\ApiResponse;
use App\Models\Application;
use App\Models\JobOffer;
use App\Services\Jobs\ApplicationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Côté entreprise : candidatures reçues, Kanban en 9 étapes, CV.
 */
class ApplicationReviewController extends Controller
{
    private const RELATIONS = [
        'jobOffer.organization',
        'jobOffer.skills',
        'candidate.profile.city', 'candidate.profile.commune',
        'candidate.skills',
        'candidate.experiences.city', 'candidate.experiences.commune',
        'candidate.educations',
        'history.author',
    ];

    public function index(Request $request, JobOffer $job): JsonResponse
    {
        $this->authorize('manage', $job);
        $request->validate(['status' => ['nullable', Rule::enum(ApplicationStatus::class)]]);

        $applications = $job->applications()
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->with(self::RELATIONS)
            ->oldest('id')
            ->paginate(50);

        $this->enableMatching($request);

        return ApplicationReviewResource::collection($applications)->response();
    }

    /** Nombre de candidatures par étape, pour le tableau Kanban. */
    public function board(JobOffer $job): JsonResponse
    {
        $this->authorize('manage', $job);

        $counts = $job->applications()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return ApiResponse::success(collect(ApplicationStatus::cases())->map(fn (ApplicationStatus $status) => [
            'status' => $status->value,
            'label' => $status->label(),
            'stage' => $status->stage(),
            'count' => (int) ($counts[$status->value] ?? 0),
        ])->values());
    }

    public function show(Request $request, Application $application): JsonResponse
    {
        $this->authorize('review', $application);
        $this->enableMatching($request);

        return ApiResponse::success(new ApplicationReviewResource($application->load(self::RELATIONS)));
    }

    public function updateStatus(Request $request, Application $application, ApplicationService $service): JsonResponse
    {
        $this->authorize('review', $application);

        $request->validate([
            'status' => ['required', Rule::enum(ApplicationStatus::class)->only(ApplicationStatus::recruiterChoices())],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        $service->changeStatus($application, $request->user(), ApplicationStatus::from($request->string('status')->toString()), $request->input('comment'));

        return ApiResponse::success(new ApplicationReviewResource($application->fresh(self::RELATIONS)), 'Étape mise à jour.');
    }

    public function resume(Application $application): StreamedResponse
    {
        $this->authorize('review', $application);

        $resume = $application->resume ?? abort(404);

        return Storage::disk('local')->download($resume->path, $resume->original_name);
    }

    /** Correspondance expliquée affichée au recruteur, si la fonctionnalité est ouverte (jamais de tri éliminatoire). */
    private function enableMatching(Request $request): void
    {
        ApplicationReviewResource::$matcher = app(Features::class)->enabled('ai_matching', $request->user())
            ? fn ($candidate, $job) => app(MatchingService::class)->match($candidate, $job, app(Features::class)->enabled('geo_travel_time', $request->user()))
            : null;
    }
}
