<?php

namespace App\Http\Controllers\Api\V1\Jobs;

use App\Http\Controllers\Controller;
use App\Http\Resources\InterviewResource;
use App\Http\Responses\ApiResponse;
use App\Models\Interview;
use App\Services\Jobs\InterviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Entretiens côté candidat. */
class MyInterviewController extends Controller
{
    private const RELATIONS = ['slots', 'commune.city', 'organization', 'application.jobOffer', 'application.candidate'];

    public function __construct(private readonly InterviewService $service) {}

    public function index(Request $request): JsonResponse
    {
        $interviews = Interview::query()
            ->whereHas('application', fn ($q) => $q->where('user_id', $request->user()->id))
            ->with(self::RELATIONS)
            ->latest('id')
            ->limit(100)
            ->get();

        return ApiResponse::success(InterviewResource::collection($interviews));
    }

    public function show(Request $request, Interview $interview): JsonResponse
    {
        $this->ensureOwner($request, $interview);

        return ApiResponse::success(new InterviewResource($interview->load(self::RELATIONS)));
    }

    public function confirm(Request $request, Interview $interview): JsonResponse
    {
        $this->ensureOwner($request, $interview);
        $request->validate(['slot_id' => ['required', 'integer']]);

        $this->service->confirm($interview, $request->integer('slot_id'));

        return ApiResponse::success(new InterviewResource($interview->fresh(self::RELATIONS)), 'Entretien confirmé.');
    }

    public function requestOtherSlots(Request $request, Interview $interview): JsonResponse
    {
        $this->ensureOwner($request, $interview);
        $request->validate(['message' => ['required', 'string', 'min:5', 'max:1000']], [], ['message' => 'message']);

        $this->service->requestOtherSlots($interview, $request->string('message')->toString());

        return ApiResponse::success(null, 'Votre demande a été transmise à l’entreprise.');
    }

    public function cancel(Request $request, Interview $interview): JsonResponse
    {
        $this->ensureOwner($request, $interview);
        $request->validate(['reason' => ['required', 'string', 'min:5', 'max:1000']], [], ['reason' => 'motif']);

        $this->service->cancel($interview, $request->user(), $request->string('reason')->toString());

        return ApiResponse::success(null, 'Entretien annulé.');
    }

    /** QR code à présenter à l'accueil : à actualiser toutes les 2 minutes. */
    public function qr(Request $request, Interview $interview): JsonResponse
    {
        $this->ensureOwner($request, $interview);

        return ApiResponse::success($this->service->checkInToken($interview->load('application.candidate')));
    }

    private function ensureOwner(Request $request, Interview $interview): void
    {
        abort_unless($interview->application->user_id === $request->user()->id, 404);
    }
}
