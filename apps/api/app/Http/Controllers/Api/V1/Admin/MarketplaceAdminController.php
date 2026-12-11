<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\DisputeOutcome;
use App\Enums\DisputeStatus;
use App\Enums\MissionStatus;
use App\Exceptions\ApiException;
use App\Http\Controllers\Api\V1\Marketplace\CatalogController;
use App\Http\Controllers\Api\V1\Marketplace\DisputeController;
use App\Http\Controllers\Controller;
use App\Http\Resources\Marketplace\CategoryResource;
use App\Http\Resources\Marketplace\ContractResource;
use App\Http\Resources\Marketplace\DisputeResource;
use App\Http\Resources\Marketplace\MissionCardResource;
use App\Http\Responses\ApiResponse;
use App\Models\Dispute;
use App\Models\DeliverableFile;
use App\Models\Mission;
use App\Models\ServiceCategory;
use App\Models\ServiceReview;
use App\Notifications\ServiceNotification;
use App\Services\Audit\AuditLogger;
use App\Services\Marketplace\DisputeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Supervision du module Services : modération des missions et des avis, médiation des litiges, catégories (cahier §L). */
class MarketplaceAdminController extends Controller
{
    public function __construct(private readonly AuditLogger $audit, private readonly DisputeService $disputes) {}

    public function missions(Request $request): JsonResponse
    {
        $request->validate([
            'status' => ['nullable', Rule::enum(MissionStatus::class)],
            'risk' => ['nullable', Rule::in(['medium', 'high'])],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $missions = Mission::query()
            ->with(CatalogController::CARD_RELATIONS)
            ->withCount('quotes')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')), fn ($q) => $q->where('status', '!=', MissionStatus::Draft->value))
            ->when($request->filled('risk'), fn ($q) => $q->whereIn('review_risk', $request->input('risk') === 'high' ? ['high'] : ['medium', 'high']))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', '%'.addcslashes($request->string('q')->toString(), '%_').'%')->orWhere('reference', strtoupper($request->string('q')->toString()))))
            ->orderByRaw("case review_risk when 'high' then 0 when 'medium' then 1 else 2 end")
            ->latest('published_at')
            ->paginate(25);

        $missions->getCollection()->each(fn (Mission $mission) => $mission->moderation = ['risk' => $mission->review_risk, 'reasons' => $mission->review_reasons ?? [], 'moderation_reason' => $mission->moderation_reason]);

        return MissionCardResource::collection($missions)->response();
    }

    public function suspend(Request $request, Mission $mission): JsonResponse
    {
        $reason = $request->validate(['reason' => ['required', 'string', 'min:10', 'max:1000']], [], ['reason' => 'motif'])['reason'];

        if (! in_array($mission->status, [MissionStatus::Draft, MissionStatus::Open, MissionStatus::Closed], true)) {
            throw new ApiException('Seule une mission en recherche de prestataire se suspend. Pour un contrat en cours, passez par un litige.', 'invalid_status', 422);
        }

        $previous = $mission->status;
        $mission->forceFill(['status' => MissionStatus::Suspended, 'moderation_reason' => $reason])->save();
        $this->audit->log('mission.suspended', $mission, $request->user(), ['status' => $previous->value], ['status' => 'suspended'], $reason);
        $mission->client?->notify(new ServiceNotification(ServiceNotification::MISSION_SUSPENDED, $mission, $reason));

        return ApiResponse::success(null, 'Mission suspendue : elle n’apparaît plus dans la recherche.');
    }

    public function restore(Request $request, Mission $mission): JsonResponse
    {
        $reason = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:1000']], [], ['reason' => 'motif'])['reason'];

        if ($mission->status !== MissionStatus::Suspended) {
            throw new ApiException('Cette mission n’est pas suspendue.', 'invalid_status', 422);
        }

        $status = $mission->published_at ? MissionStatus::Open : MissionStatus::Draft;
        $mission->forceFill(['status' => $status, 'moderation_reason' => null, 'review_risk' => 'low'])->save();
        $this->audit->log('mission.restored', $mission, $request->user(), ['status' => 'suspended'], ['status' => $status->value], $reason);

        return ApiResponse::success(null, 'Mission rétablie.');
    }

    public function disputes(Request $request): JsonResponse
    {
        $request->validate(['status' => ['nullable', Rule::in(['open', 'mediation', 'active', 'resolved', 'withdrawn', 'all'])]]);

        $disputes = Dispute::query()
            ->with(DisputeController::RELATIONS)
            ->when($request->input('status', 'active'), fn ($q, $status) => match ($status) {
                'active' => $q->whereIn('status', [DisputeStatus::Open->value, DisputeStatus::Mediation->value]),
                'all' => $q,
                default => $q->where('status', $status),
            })
            ->orderByRaw("case status when 'open' then 0 when 'mediation' then 1 else 2 end")
            ->latest('id')
            ->paginate(25);

        return DisputeResource::collection($disputes)->response();
    }

    /** Litige et contrat complet (jalons, livraisons, messages des parties) : la médiation voit les preuves. */
    public function dispute(Request $request, Dispute $dispute): JsonResponse
    {
        $contract = $dispute->contract->load(['client.profile', 'provider.profile', 'organization', 'mission.city', 'mission.commune', 'milestones.deliverables.files', 'checkIns', 'openDispute', 'disputes']);
        $messages = $contract->messages()->with('author.profile')->latest('id')->limit(200)->get();

        return ApiResponse::success([
            'dispute' => (new DisputeResource($dispute->load(DisputeController::RELATIONS)))->toArray($request),
            'contract' => (new ContractResource($contract))->toArray($request),
            'contract_messages' => \App\Http\Resources\Marketplace\MessageResource::collection($messages)->toArray($request),
        ]);
    }

    public function take(Request $request, Dispute $dispute): JsonResponse
    {
        $this->disputes->take($dispute, $request->user());

        return ApiResponse::success(new DisputeResource($dispute->fresh()->load(DisputeController::RELATIONS)), 'Litige pris en médiation.');
    }

    public function message(Request $request, Dispute $dispute): JsonResponse
    {
        $request->validate(['body' => ['required', 'string', 'min:2', 'max:5000'], 'file' => DisputeController::FILE_RULE], [], ['body' => 'message']);
        if ($dispute->status === DisputeStatus::Open) {
            $this->disputes->take($dispute, $request->user());
        }
        $this->disputes->message($dispute->fresh(), $request->user(), $request->string('body')->toString(), $request->file('file'), true);

        return ApiResponse::success(new DisputeResource($dispute->fresh()->load(DisputeController::RELATIONS)), 'Message envoyé aux deux parties.');
    }

    public function resolve(Request $request, Dispute $dispute): JsonResponse
    {
        $data = $request->validate([
            'outcome' => ['required', Rule::enum(DisputeOutcome::class)],
            'resolution' => ['required', 'string', 'min:30', 'max:5000'],
            'contract_action' => ['required', Rule::in(DisputeService::CONTRACT_ACTIONS)],
        ], [], ['outcome' => 'décision', 'resolution' => 'motivation', 'contract_action' => 'suite du contrat']);

        $this->disputes->resolve($dispute, $request->user(), DisputeOutcome::from($data['outcome']), $data['resolution'], $data['contract_action']);

        return ApiResponse::success(new DisputeResource($dispute->fresh()->load(DisputeController::RELATIONS)), 'Décision enregistrée et envoyée aux deux parties.');
    }

    /** Pièce jointe d'un message du contrat en litige (preuve). */
    public function contractMessageFile(Dispute $dispute, \App\Models\ContractMessage $message): StreamedResponse
    {
        abort_unless((int) $message->contract_id === (int) $dispute->contract_id && $message->file_path, 404);

        return DisputeController::stream($message->file_path, $message->file_name);
    }

    public function deliverableFile(DeliverableFile $file): StreamedResponse
    {
        return DisputeController::stream($file->path, $file->name);
    }

    public function categories(): JsonResponse
    {
        return ApiResponse::success(CategoryResource::collection(ServiceCategory::withCount('missions')->orderBy('position')->orderBy('name')->get()));
    }

    public function storeCategory(Request $request): JsonResponse
    {
        $data = $this->validateCategory($request, true);
        $category = ServiceCategory::create($data);
        $this->audit->log('service_category.created', $category, $request->user(), newValues: $data);

        return ApiResponse::created(new CategoryResource($category), 'Catégorie ajoutée.');
    }

    public function updateCategory(Request $request, ServiceCategory $category): JsonResponse
    {
        $data = $this->validateCategory($request, false);
        $old = $category->only(array_keys($data));
        $category->update($data);
        $this->audit->log('service_category.updated', $category, $request->user(), $old, $data);

        return ApiResponse::success(new CategoryResource($category), 'Catégorie modifiée.');
    }

    public function hideReview(Request $request, ServiceReview $review): JsonResponse
    {
        $data = $request->validate(['hidden' => ['required', 'boolean'], 'reason' => ['required', 'string', 'min:5', 'max:1000']], [], ['reason' => 'motif']);
        $review->forceFill(['is_hidden' => $data['hidden']])->save();
        $this->audit->log($data['hidden'] ? 'service_review.hidden' : 'service_review.shown', $review, $request->user(), reason: $data['reason']);
        $review->subject?->providerProfile?->refreshReputation();

        return ApiResponse::success(null, $data['hidden'] ? 'Avis masqué.' : 'Avis de nouveau visible.');
    }

    private function validateCategory(Request $request, bool $creating): array
    {
        return $request->validate([
            'name' => [$creating ? 'required' : 'sometimes', 'string', 'min:2', 'max:100'],
            'icon' => ['sometimes', 'nullable', 'string', 'max:40', 'regex:/^[a-z0-9\-]+$/'],
            'position' => ['sometimes', 'integer', 'min:0', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
        ], [], ['name' => 'nom', 'icon' => 'icône']);
    }
}
