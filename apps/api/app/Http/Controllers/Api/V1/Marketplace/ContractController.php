<?php

namespace App\Http\Controllers\Api\V1\Marketplace;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Resources\Marketplace\ContractCardResource;
use App\Http\Resources\Marketplace\ContractResource;
use App\Http\Resources\Marketplace\MessageResource;
use App\Http\Resources\Marketplace\ReviewResource;
use App\Http\Responses\ApiResponse;
use App\Models\Contract;
use App\Models\ContractMessage;
use App\Models\ContractMilestone;
use App\Models\DeliverableFile;
use App\Services\Marketplace\ContractService;
use App\Services\Marketplace\DeliveryService;
use App\Services\Marketplace\ReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Contrats des deux parties : signature, jalons, livraisons, règlements, messagerie, pointage, avis (cahier §C.4–C.6). */
class ContractController extends Controller
{
    public const RELATIONS = [
        'client.profile', 'provider.profile', 'provider.providerProfile', 'organization',
        'mission.city', 'mission.commune',
        'milestones.deliverables.files', 'checkIns', 'openDispute', 'disputes',
    ];

    public function __construct(
        private readonly ContractService $contracts,
        private readonly DeliveryService $delivery,
        private readonly ReviewService $reviews,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'role' => ['nullable', Rule::in(['client', 'provider', 'all'])],
            'state' => ['nullable', Rule::in(['active', 'done', 'all'])],
        ]);
        $user = $request->user();
        $organizations = $user->organizations()->wherePivotIn('role', ['owner', 'admin', 'recruiter'])->pluck('organizations.id');
        $role = $request->input('role', 'all');

        $query = Contract::query()
            ->where(function ($q) use ($user, $organizations, $role) {
                if ($role !== 'client') {
                    $q->orWhere('provider_id', $user->id);
                }
                if ($role !== 'provider') {
                    $q->orWhere('client_id', $user->id)->orWhereIn('organization_id', $organizations);
                }
            })
            ->with(['client.profile', 'provider.profile', 'milestones', 'organization'])
            ->latest('updated_at');

        match ($request->input('state', 'all')) {
            'active' => $query->whereIn('status', ['pending_signature', 'active', 'disputed']),
            'done' => $query->whereIn('status', ['completed', 'cancelled']),
            default => null,
        };

        return ContractCardResource::collection($query->paginate(20))->response();
    }

    public function show(Request $request, Contract $contract): JsonResponse
    {
        $this->party($request, $contract);

        return ApiResponse::success(new ContractResource($contract->load(self::RELATIONS)));
    }

    public function sign(Request $request, Contract $contract): JsonResponse
    {
        $this->provider($request, $contract);
        $data = $request->validate([
            'accept_terms' => ['accepted'],
            'terms_hash' => ['required', 'string', 'size:64'],
        ], ['accept_terms.accepted' => 'Lisez et acceptez les conditions du contrat pour le signer.']);

        $this->contracts->sign($contract, $request->user(), (string) $request->ip(), $data['terms_hash']);

        return $this->fresh($contract, 'Contrat signé : la mission démarre.');
    }

    /** Refus du prestataire, ou retrait de l'acceptation par le client, avant la signature du prestataire. */
    public function release(Request $request, Contract $contract): JsonResponse
    {
        $this->party($request, $contract);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:1000']]);
        $this->contracts->release($contract, $request->user(), $data['reason'] ?? null);

        return $this->fresh($contract, 'Contrat abandonné avant son démarrage. La mission est de nouveau ouverte aux devis.');
    }

    public function cancel(Request $request, Contract $contract): JsonResponse
    {
        $this->party($request, $contract);
        $data = $request->validate(['reason' => ['required', 'string', 'min:10', 'max:1000']], [], ['reason' => 'motif']);
        $this->contracts->cancel($contract, $request->user(), $data['reason']);

        return $this->fresh($contract, 'Contrat annulé. L’autre partie est prévenue.');
    }

    public function messages(Request $request, Contract $contract): JsonResponse
    {
        $this->party($request, $contract);
        $messages = $contract->messages()->with('author.profile')->latest('id')->paginate(50);

        return MessageResource::collection($messages)->response();
    }

    public function postMessage(Request $request, Contract $contract): JsonResponse
    {
        $this->party($request, $contract);
        $request->validate([
            'body' => ['required_without:file', 'nullable', 'string', 'max:5000'],
            'file' => ['nullable', 'file', 'max:10240', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,odt,ods,txt,jpg,jpeg,png,webp,zip,dwg,dxf'],
        ], [], ['body' => 'message', 'file' => 'fichier']);

        $message = $this->contracts->message($contract, $request->user(), $request->input('body'), $request->file('file'));

        return ApiResponse::created(new MessageResource($message->load('author.profile')));
    }

    public function messageFile(Request $request, Contract $contract, ContractMessage $message): StreamedResponse
    {
        $this->party($request, $contract);
        abort_unless((int) $message->contract_id === (int) $contract->id && $message->file_path, 404);

        return $this->download($message->file_path, $message->file_name);
    }

    public function qr(Request $request, Contract $contract): JsonResponse
    {
        $this->client($request, $contract);
        $contract->load('mission');

        return ApiResponse::success($this->contracts->checkInToken($contract));
    }

    public function checkIn(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:1000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
        ]);

        $checkIn = $this->contracts->checkIn($data['token'], $request->user(), isset($data['latitude']) ? (float) $data['latitude'] : null, isset($data['longitude']) ? (float) $data['longitude'] : null);
        $contract = $checkIn->contract;

        return ApiResponse::success([
            'contract_id' => $contract->public_id,
            'title' => $contract->title,
            'checked_in_at' => $checkIn->checked_in_at->toIso8601String(),
            'distance_m' => $checkIn->distance_m,
        ], 'Arrivée enregistrée : '.$contract->title.'.');
    }

    public function start(Request $request, ContractMilestone $milestone): JsonResponse
    {
        $this->provider($request, $milestone->contract);
        $this->delivery->start($milestone, $request->user());

        return $this->fresh($milestone->contract, 'Jalon commencé.');
    }

    public function deliver(Request $request, ContractMilestone $milestone): JsonResponse
    {
        $this->provider($request, $milestone->contract);
        $data = $request->validate([
            'message' => ['required', 'string', 'max:5000'],
            'links' => ['nullable', 'array', 'max:10'],
            'links.*' => ['url:https,http', 'max:500'],
            'files' => ['nullable', 'array', 'max:'.DeliveryService::MAX_FILES],
            'files.*' => ['file', 'max:20480', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,odt,ods,odp,txt,csv,jpg,jpeg,png,webp,gif,mp4,zip,rar,7z,dwg,dxf,psd,ai,svg'],
        ], [], ['message' => 'message', 'links.*' => 'lien', 'files.*' => 'fichier']);

        $this->delivery->deliver($milestone, $request->user(), $data['message'], $request->file('files', []), array_values($data['links'] ?? []));

        return $this->fresh($milestone->contract, 'Livraison envoyée au client.');
    }

    public function approve(Request $request, ContractMilestone $milestone): JsonResponse
    {
        $this->client($request, $milestone->contract);
        $data = $request->validate(['note' => ['nullable', 'string', 'max:2000']]);
        $this->delivery->approve($milestone, $request->user(), $data['note'] ?? null);

        return $this->fresh($milestone->contract, 'Jalon validé.');
    }

    public function requestRevision(Request $request, ContractMilestone $milestone): JsonResponse
    {
        $this->client($request, $milestone->contract);
        $data = $request->validate(['reason' => ['required', 'string', 'min:15', 'max:3000']], [], ['reason' => 'motif']);
        $this->delivery->requestRevision($milestone, $request->user(), $data['reason']);

        return $this->fresh($milestone->contract, 'Corrections demandées. Le prestataire est prévenu.');
    }

    public function declarePayment(Request $request, ContractMilestone $milestone): JsonResponse
    {
        $this->client($request, $milestone->contract);
        $data = $request->validate([
            'method' => ['required', Rule::in(['mobile_money', 'bank_transfer', 'cash', 'other'])],
            'reference' => ['nullable', 'string', 'max:100'],
        ], [], ['method' => 'moyen de règlement', 'reference' => 'référence']);
        $this->delivery->declarePayment($milestone, $request->user(), $data['method'], $data['reference'] ?? null);

        return $this->fresh($milestone->contract, 'Règlement déclaré. Le prestataire confirmera sa réception.');
    }

    public function confirmPayment(Request $request, ContractMilestone $milestone): JsonResponse
    {
        $this->provider($request, $milestone->contract);
        $this->delivery->confirmPayment($milestone, $request->user());

        return $this->fresh($milestone->contract, 'Réception du règlement confirmée.');
    }

    public function deliverableFile(Request $request, DeliverableFile $file): StreamedResponse
    {
        $contract = $file->deliverable->milestone->contract;
        $this->party($request, $contract);

        return $this->download($file->path, $file->name);
    }

    public function review(Request $request, Contract $contract): JsonResponse
    {
        $this->party($request, $contract);
        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'quality' => ['nullable', 'integer', 'between:1,5'],
            'timeliness' => ['nullable', 'integer', 'between:1,5'],
            'communication' => ['nullable', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ], [], ['rating' => 'note', 'comment' => 'commentaire']);

        $review = $this->reviews->submit($contract, $request->user(), $data);

        return ApiResponse::created(new ReviewResource($review), $review->published_at
            ? 'Merci ! Les deux avis sont maintenant publiés.'
            : 'Merci ! Votre avis sera publié quand l’autre partie aura donné le sien, ou dans 14 jours.');
    }

    private function fresh(Contract $contract, string $message): JsonResponse
    {
        return ApiResponse::success(new ContractResource($contract->fresh()->load(self::RELATIONS)), $message);
    }

    private function download(string $path, string $name): StreamedResponse
    {
        if (! Storage::disk('local')->exists($path)) {
            throw new ApiException('Document introuvable.', 'not_found', 404);
        }

        return Storage::disk('local')->download($path, $name, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    private function party(Request $request, Contract $contract): void
    {
        if (! $contract->isParty($request->user())) {
            throw new ApiException('Contrat introuvable.', 'not_found', 404);
        }
    }

    private function client(Request $request, Contract $contract): void
    {
        if (! $contract->isClientSide($request->user())) {
            throw new ApiException($contract->isProvider($request->user()) ? 'Cette action revient au client.' : 'Contrat introuvable.', $contract->isProvider($request->user()) ? 'forbidden' : 'not_found', $contract->isProvider($request->user()) ? 403 : 404);
        }
    }

    private function provider(Request $request, Contract $contract): void
    {
        if (! $contract->isProvider($request->user())) {
            throw new ApiException($contract->isClientSide($request->user()) ? 'Cette action revient au prestataire.' : 'Contrat introuvable.', $contract->isClientSide($request->user()) ? 'forbidden' : 'not_found', $contract->isClientSide($request->user()) ? 403 : 404);
        }
    }
}
