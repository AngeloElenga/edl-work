<?php

namespace App\Http\Controllers\Api\V1\Marketplace;

use App\Enums\MissionStatus;
use App\Enums\QuoteStatus;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Marketplace\MissionRequest;
use App\Http\Resources\Marketplace\MissionCardResource;
use App\Http\Resources\Marketplace\MissionManageResource;
use App\Http\Resources\Marketplace\ProviderCardResource;
use App\Http\Resources\Marketplace\QuoteResource;
use App\Http\Responses\ApiResponse;
use App\Models\Mission;
use App\Models\MissionAttachment;
use App\Models\Organization;
use App\Models\User;
use App\Services\AI\AiService;
use App\Services\Marketplace\MissionService;
use App\Services\Marketplace\ServiceMatchingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Missions du client : rédaction, publication, invitations, comparaison des devis (cahier §C.2–C.3). */
class MissionManageController extends Controller
{
    public function __construct(private readonly MissionService $missions, private readonly ServiceMatchingService $matching) {}

    /** Mes missions, et celles des organisations où je gère les achats (recruteur ou plus). */
    public function index(Request $request): JsonResponse
    {
        $request->validate(['state' => ['nullable', Rule::in(['active', 'done', 'all'])]]);
        $user = $request->user();
        $organizations = $user->organizations()->wherePivotIn('role', ['owner', 'admin', 'recruiter'])->pluck('organizations.id');

        $query = Mission::query()
            ->where(fn ($q) => $q->where('client_id', $user->id)->orWhereIn('organization_id', $organizations))
            ->with([...CatalogController::CARD_RELATIONS, 'contract'])
            ->withCount([
                'quotes' => fn ($q) => $q->whereIn('status', [QuoteStatus::Submitted->value, QuoteStatus::Accepted->value]),
                'quotes as shortlisted_count' => fn ($q) => $q->where('shortlisted', true)->where('status', QuoteStatus::Submitted->value),
            ])
            ->latest('updated_at');

        match ($request->input('state', 'active')) {
            'active' => $query->whereIn('status', ['draft', 'open', 'closed', 'awarded', 'suspended']),
            'done' => $query->whereIn('status', ['completed', 'cancelled']),
            default => null,
        };

        return MissionManageResource::collection($query->paginate(20))->response();
    }

    public function store(MissionRequest $request): JsonResponse
    {
        $organization = $request->filled('organization_id')
            ? Organization::where('public_id', $request->input('organization_id'))->firstOrFail()
            : null;

        $mission = $this->missions->create($request->user(), $request->validated(), $organization);

        return ApiResponse::created(new MissionManageResource($this->load($mission)), 'Mission enregistrée en brouillon.');
    }

    public function show(Request $request, Mission $mission): JsonResponse
    {
        $this->manage($request, $mission);

        return ApiResponse::success(new MissionManageResource($this->load($mission)));
    }

    public function update(MissionRequest $request, Mission $mission): JsonResponse
    {
        $this->manage($request, $mission);
        $this->missions->update($mission, $request->validated());

        return ApiResponse::success(new MissionManageResource($this->load($mission)), 'Mission enregistrée.');
    }

    public function destroy(Request $request, Mission $mission): JsonResponse
    {
        $this->manage($request, $mission);
        $this->missions->delete($mission, $request->user());

        return ApiResponse::success(null, 'Brouillon supprimé.');
    }

    public function publish(Request $request, Mission $mission): JsonResponse
    {
        $this->manage($request, $mission);
        $this->missions->ensureCanHire($request->user());
        $this->missions->publish($mission, $request->user());

        return ApiResponse::success(new MissionManageResource($this->load($mission)), 'Mission publiée : les prestataires peuvent vous envoyer leurs devis.');
    }

    public function close(Request $request, Mission $mission): JsonResponse
    {
        $this->manage($request, $mission);
        $this->missions->close($mission, $request->user());

        return ApiResponse::success(new MissionManageResource($this->load($mission)), 'La mission ne reçoit plus de nouveaux devis.');
    }

    public function cancel(Request $request, Mission $mission): JsonResponse
    {
        $this->manage($request, $mission);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:1000']]);
        $this->missions->cancel($mission, $request->user(), $data['reason'] ?? null);

        return ApiResponse::success(new MissionManageResource($this->load($mission)), 'Mission annulée. Les prestataires qui avaient répondu sont prévenus.');
    }

    public function attach(Request $request, Mission $mission): JsonResponse
    {
        $this->manage($request, $mission);
        $request->validate(['file' => ['required', 'file', 'max:10240', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,odt,ods,txt,jpg,jpeg,png,webp,dwg,dxf,zip']], [], ['file' => 'pièce jointe']);
        $this->missions->attach($mission, $request->file('file'));

        return ApiResponse::success(new MissionManageResource($this->load($mission)), 'Pièce jointe ajoutée.');
    }

    public function detach(Request $request, Mission $mission, MissionAttachment $attachment): JsonResponse
    {
        $this->manage($request, $mission);
        abort_unless((int) $attachment->mission_id === (int) $mission->id, 404);
        $this->missions->detach($attachment);

        return ApiResponse::success(new MissionManageResource($this->load($mission)), 'Pièce jointe retirée.');
    }

    public function invite(Request $request, Mission $mission): JsonResponse
    {
        $this->manage($request, $mission);
        $data = $request->validate(['edl_id' => ['required', 'string', 'max:20']], [], ['edl_id' => 'identifiant EDL']);
        $provider = User::where('edl_id', strtoupper(trim($data['edl_id'])))->with('providerProfile')->first()
            ?? throw new ApiException('Aucun compte avec cet identifiant.', 'not_found', 404);

        $this->missions->invite($mission, $provider, $request->user());

        return ApiResponse::success(new MissionManageResource($this->load($mission)), $provider->full_name.' est invité à proposer un devis.');
    }

    /** Devis reçus, comparables côte à côte, avec la correspondance de chaque prestataire. */
    public function quotes(Request $request, Mission $mission): JsonResponse
    {
        $this->manage($request, $mission);
        $mission->load(['skills', 'city']);

        $quotes = $mission->quotes()
            ->whereIn('status', [QuoteStatus::Submitted->value, QuoteStatus::Accepted->value, QuoteStatus::Rejected->value, QuoteStatus::Declined->value])
            ->with(['provider.profile', 'provider.skills', 'provider.providerProfile.categories', 'provider.providerProfile.city', 'provider.providerProfile.commune', 'provider.providerProfile.user.profile', 'provider.providerProfile.user.skills', 'contract'])
            ->orderByRaw("case status when 'accepted' then 0 when 'submitted' then 1 else 2 end")
            ->orderByDesc('shortlisted')
            ->orderBy('amount')
            ->get();

        $quotes->each(function ($quote) use ($mission) {
            if ($quote->provider?->providerProfile) {
                $quote->match = $this->matching->match($quote->provider->providerProfile, $mission);
            }
        });

        return ApiResponse::success(QuoteResource::collection($quotes));
    }

    public function suggestedProviders(Request $request, Mission $mission): JsonResponse
    {
        $this->manage($request, $mission);
        $mission->load(['skills', 'city']);
        $invited = $mission->invitations()->pluck('provider_id');
        $quoted = $mission->quotes()->pluck('provider_id');

        $rows = $this->matching->providersFor($mission, 20)
            ->reject(fn ($row) => $invited->contains($row['provider']->user_id) || $quoted->contains($row['provider']->user_id))
            ->take(10)->values();

        return ApiResponse::success($rows->map(fn ($row) => [
            ...(new ProviderCardResource($row['provider']))->toArray($request),
            'match' => $row['match'],
        ]));
    }

    /** Brouillon de mission proposé par l'IA à partir d'un titre et de quelques notes. Rien n'est enregistré. */
    public function aiDraft(Request $request, AiService $ai): JsonResponse
    {
        $this->missions->ensureCanHire($request->user());
        $data = $request->validate([
            'title' => ['required', 'string', 'min:5', 'max:150'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'category' => ['nullable', 'string', 'max:100'],
        ], [], ['title' => 'titre', 'notes' => 'notes']);

        $answer = $ai->json('mission_writing', $request->user(), <<<'TXT'
Tu aides un client de Kinshasa (RDC) à décrire une mission de sous-traitance pour recevoir des devis précis, en français simple.
N'invente ni budget, ni date, ni adresse. Ne demande jamais d'argent au prestataire.
Format : {"description": "contexte et besoin (4 à 8 phrases)", "deliverables": "liste à puces avec des tirets de ce qui doit être livré ou réalisé", "skills": ["compétence"]}
TXT, implode("\n", array_filter([
            'Titre : '.$data['title'],
            ! empty($data['category']) ? 'Domaine : '.$data['category'] : null,
            ! empty($data['notes']) ? "Notes du client :\n".$data['notes'] : null,
        ])), 1200);

        return ApiResponse::success([
            'description' => Str::limit(trim((string) ($answer['description'] ?? '')), 10000, ''),
            'deliverables' => Str::limit(trim((string) ($answer['deliverables'] ?? '')), 5000, ''),
            'skills' => collect((array) ($answer['skills'] ?? []))->filter(fn ($s) => is_string($s) && mb_strlen(trim($s)) >= 2)->map(fn ($s) => Str::limit(trim($s), 100, ''))->unique()->take(10)->values(),
            'generated' => true,
        ], 'Proposition générée par l’IA : relisez et adaptez avant d’enregistrer.');
    }

    private function manage(Request $request, Mission $mission): void
    {
        if (! $mission->isManagedBy($request->user())) {
            throw new ApiException('Mission introuvable.', 'not_found', 404);
        }

        if ($mission->status === MissionStatus::Suspended && ! $request->isMethod('get')) {
            throw new ApiException('Cette mission est suspendue par la modération'.($mission->moderation_reason ? ' : '.$mission->moderation_reason : '.'), 'suspended', 423);
        }
    }

    private function load(Mission $mission): Mission
    {
        $quoted = $mission->quotes()->pluck('provider_id');
        $mission->load(['invitations.provider.profile']);
        $mission->invitations->each(fn ($invitation) => $invitation->quoted = $quoted->contains($invitation->provider_id));

        return $mission->load([...CatalogController::CARD_RELATIONS, 'quartier', 'attachments', 'contract'])
            ->loadCount([
                'quotes' => fn ($q) => $q->whereIn('status', [QuoteStatus::Submitted->value, QuoteStatus::Accepted->value]),
                'quotes as shortlisted_count' => fn ($q) => $q->where('shortlisted', true)->where('status', QuoteStatus::Submitted->value),
            ]);
    }
}
