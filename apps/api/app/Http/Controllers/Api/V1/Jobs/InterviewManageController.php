<?php

namespace App\Http\Controllers\Api\V1\Jobs;

use App\Enums\InterviewRecommendation;
use App\Enums\InterviewStatus;
use App\Enums\InterviewType;
use App\Enums\OrganizationRole;
use App\Http\Controllers\Controller;
use App\Http\Resources\InterviewManageResource;
use App\Http\Responses\ApiResponse;
use App\Models\Application;
use App\Models\Interview;
use App\Models\Organization;
use App\Services\Jobs\InterviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Entretiens côté équipe de recrutement. */
class InterviewManageController extends Controller
{
    private const RELATIONS = ['slots', 'commune.city', 'organization', 'application.jobOffer', 'application.candidate'];

    public function __construct(private readonly InterviewService $service) {}

    public function store(Request $request, Application $application): JsonResponse
    {
        $this->authorize('review', $application);

        $data = $request->validate([
            'type' => ['required', Rule::enum(InterviewType::class)],
            'slots' => ['required', 'array', 'min:1', 'max:5'],
            'slots.*' => ['required', 'date', 'after:+30 minutes'],
            'duration_minutes' => ['sometimes', 'integer', 'min:10', 'max:480'],
            'location' => ['nullable', 'string', 'max:255'],
            'commune_id' => ['nullable', 'integer', 'exists:communes,id'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'video_link' => ['nullable', 'url:https', 'max:500'],
            'instructions' => ['nullable', 'string', 'max:2000'],
        ], ['slots.*.after' => 'Chaque créneau doit commencer au moins 30 minutes après maintenant.'], ['slots' => 'créneaux']);

        $interview = $this->service->propose($application, $request->user(), $data);

        return ApiResponse::created(new InterviewManageResource($interview->load(self::RELATIONS)), 'Créneaux envoyés au candidat.');
    }

    /** Calendrier des entretiens de l'organisation. */
    public function index(Request $request, Organization $organization): JsonResponse
    {
        abort_unless($organization->hasRole($request->user(), OrganizationRole::Recruiter), 403);

        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'status' => ['nullable', Rule::enum(InterviewStatus::class)],
        ]);

        $interviews = Interview::where('organization_id', $organization->id)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('from'), fn ($q) => $q->where(fn ($w) => $w->whereNull('scheduled_at')->orWhere('scheduled_at', '>=', $request->date('from'))))
            ->when($request->filled('to'), fn ($q) => $q->where(fn ($w) => $w->whereNull('scheduled_at')->orWhere('scheduled_at', '<=', $request->date('to')->endOfDay())))
            ->with(self::RELATIONS)
            ->orderByRaw('scheduled_at is null')
            ->orderBy('scheduled_at')
            ->limit(200)
            ->get();

        return ApiResponse::success(InterviewManageResource::collection($interviews));
    }

    public function show(Interview $interview): JsonResponse
    {
        $this->authorize('review', $interview->application);

        return ApiResponse::success(new InterviewManageResource($interview->load(self::RELATIONS)));
    }

    public function reschedule(Request $request, Interview $interview): JsonResponse
    {
        $this->authorize('review', $interview->application);
        $request->validate([
            'slots' => ['required', 'array', 'min:1', 'max:5'],
            'slots.*' => ['required', 'date', 'after:+30 minutes'],
        ]);

        $this->service->reschedule($interview, $request->user(), $request->input('slots'));

        return ApiResponse::success(new InterviewManageResource($interview->fresh(self::RELATIONS)), 'Nouveaux créneaux envoyés.');
    }

    public function cancel(Request $request, Interview $interview): JsonResponse
    {
        $this->authorize('review', $interview->application);
        $request->validate(['reason' => ['required', 'string', 'min:5', 'max:1000']], [], ['reason' => 'motif']);

        $this->service->cancel($interview, $request->user(), $request->string('reason')->toString());

        return ApiResponse::success(null, 'Entretien annulé. Le candidat est prévenu.');
    }

    /** Scan du QR code présenté par le candidat. */
    public function checkIn(Request $request): JsonResponse
    {
        $request->validate(['token' => ['required', 'string', 'max:1000']]);

        $interview = $this->service->checkIn($request->string('token')->toString(), $request->user());

        return ApiResponse::success(new InterviewManageResource($interview->load(self::RELATIONS)), 'Arrivée du candidat enregistrée.');
    }

    public function complete(Request $request, Interview $interview): JsonResponse
    {
        $this->authorize('review', $interview->application);

        $data = $request->validate([
            'report' => ['required', 'string', 'min:10', 'max:10000'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'recommendation' => ['required', Rule::enum(InterviewRecommendation::class)],
        ], [], ['report' => 'compte rendu', 'rating' => 'note', 'recommendation' => 'recommandation']);

        $this->service->complete($interview, $request->user(), $data);

        return ApiResponse::success(new InterviewManageResource($interview->fresh(self::RELATIONS)), 'Compte rendu enregistré.');
    }

    public function noShow(Request $request, Interview $interview): JsonResponse
    {
        $this->authorize('review', $interview->application);

        $this->service->markNoShow($interview, $request->user());

        return ApiResponse::success(null, 'Absence du candidat enregistrée.');
    }
}
