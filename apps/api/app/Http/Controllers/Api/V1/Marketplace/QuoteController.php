<?php

namespace App\Http\Controllers\Api\V1\Marketplace;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Marketplace\QuoteRequest;
use App\Http\Resources\Marketplace\ContractResource;
use App\Http\Resources\Marketplace\QuoteResource;
use App\Http\Responses\ApiResponse;
use App\Models\Mission;
use App\Models\Quote;
use App\Services\AI\AiService;
use App\Services\Marketplace\ContractService;
use App\Services\Marketplace\QuoteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Devis : envoi et suivi par le prestataire, décision du client (cahier §C.3). */
class QuoteController extends Controller
{
    public function __construct(private readonly QuoteService $quotes, private readonly ContractService $contracts) {}

    public function store(QuoteRequest $request, string $mission): JsonResponse
    {
        $mission = Mission::where('public_id', $mission)->with(['client', 'organization'])->firstOrFail();
        $quote = $this->quotes->submit($mission, $request->user(), $request->validated());

        return ApiResponse::created(new QuoteResource($this->load($quote)), 'Devis envoyé au client.');
    }

    /** Mes devis de prestataire. */
    public function mine(Request $request): JsonResponse
    {
        $request->validate(['state' => ['nullable', Rule::in(['open', 'closed', 'all'])]]);

        $query = Quote::where('provider_id', $request->user()->id)
            ->with(['mission' => fn ($q) => $q->withTrashed()->with(CatalogController::CARD_RELATIONS), 'contract'])
            ->latest('updated_at');

        match ($request->input('state', 'all')) {
            'open' => $query->where('status', 'submitted'),
            'closed' => $query->where('status', '!=', 'submitted'),
            default => null,
        };

        return QuoteResource::collection($query->paginate(20))->response();
    }

    public function show(Request $request, Quote $quote): JsonResponse
    {
        $this->own($request, $quote);

        return ApiResponse::success(new QuoteResource($this->load($quote)));
    }

    public function update(QuoteRequest $request, Quote $quote): JsonResponse
    {
        $this->own($request, $quote);
        $this->quotes->update($quote, $request->validated());

        return ApiResponse::success(new QuoteResource($this->load($quote)), 'Devis mis à jour. Le client voit la nouvelle version.');
    }

    public function withdraw(Request $request, Quote $quote): JsonResponse
    {
        $this->own($request, $quote);
        $this->quotes->withdraw($quote, $request->user());

        return ApiResponse::success(new QuoteResource($this->load($quote)), 'Devis retiré.');
    }

    public function shortlist(Request $request, Quote $quote): JsonResponse
    {
        $this->client($request, $quote);
        $data = $request->validate(['shortlisted' => ['required', 'boolean']]);
        $this->quotes->shortlist($quote, $data['shortlisted']);

        return ApiResponse::success(['shortlisted' => $quote->shortlisted], $quote->shortlisted ? 'Devis présélectionné.' : 'Devis retiré de la présélection.');
    }

    public function reject(Request $request, Quote $quote): JsonResponse
    {
        $this->client($request, $quote);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:1000']]);
        $this->quotes->reject($quote, $request->user(), $data['reason'] ?? null);

        return ApiResponse::success(['status' => $quote->status->value], 'Devis écarté. Le prestataire est prévenu.');
    }

    /** Le client accepte un devis et signe le contrat qui en découle. */
    public function accept(Request $request, Quote $quote): JsonResponse
    {
        $this->client($request, $quote);
        $request->validate(['accept_terms' => ['accepted']], ['accept_terms.accepted' => 'Lisez et acceptez les conditions du contrat pour continuer.']);

        $contract = $this->contracts->accept($quote, $request->user(), (string) $request->ip());
        $contract->load(ContractController::RELATIONS);

        return ApiResponse::created(new ContractResource($contract), 'Contrat signé de votre côté. Le prestataire est invité à le signer.');
    }

    /** Proposition de devis rédigée par l'IA à partir de la mission (texte public) et des notes du prestataire. */
    public function aiDraft(Request $request, string $mission, AiService $ai): JsonResponse
    {
        $mission = Mission::where('public_id', $mission)->with(['category', 'skills'])->firstOrFail();
        $user = $request->user();
        if (! $user->provides() || $user->providerProfile === null) {
            throw new ApiException('Complétez votre profil de prestataire pour utiliser l’assistant.', 'provider_profile_missing', 422);
        }
        if (! $mission->acceptsQuotes() || $mission->isOwnFor($user)) {
            throw new ApiException('Cette mission ne reçoit pas de devis de votre part.', 'mission_closed', 422);
        }

        $data = $request->validate([
            'notes' => ['nullable', 'string', 'max:2000'],
            'amount' => ['nullable', 'integer', 'min:1'],
            'delivery_days' => ['nullable', 'integer', 'min:1', 'max:730'],
        ]);

        $answer = $ai->json('quote_writing', $user, <<<'TXT'
Tu aides un prestataire de Kinshasa (RDC) à rédiger un devis clair et honnête, en français professionnel simple.
Propose une démarche concrète et des jalons. N'invente pas de références ni de diplômes. N'ajoute aucun frais caché.
Si un prix total est donné, les montants des jalons doivent l'atteindre exactement ; sinon, laisse les montants à 0.
Format : {"message": "démarche proposée (5 à 10 phrases)", "milestones": [{"title": "", "description": "", "share_percent": nombre, "due_in_days": nombre}], "warranty": "garantie proposée ou null"}
TXT, implode("\n", array_filter([
            'Mission : '.$mission->title,
            $mission->category ? 'Domaine : '.$mission->category->name : null,
            'Description : '.Str::limit($mission->description, 3000),
            $mission->deliverables ? 'Livrables attendus : '.Str::limit($mission->deliverables, 1500) : null,
            $mission->skills->isNotEmpty() ? 'Compétences : '.$mission->skills->pluck('name')->implode(', ') : null,
            ! empty($data['amount']) ? 'Prix total envisagé : '.$data['amount'].' '.$mission->currency->value : null,
            ! empty($data['delivery_days']) ? 'Délai envisagé : '.$data['delivery_days'].' jours' : null,
            ! empty($data['notes']) ? "Notes du prestataire :\n".$data['notes'] : null,
        ])), 1500);

        $amount = (int) ($data['amount'] ?? 0);
        $days = (int) ($data['delivery_days'] ?? 0);
        $items = collect((array) ($answer['milestones'] ?? []))
            ->filter(fn ($m) => is_array($m) && is_string($m['title'] ?? null) && mb_strlen(trim($m['title'])) >= 3)
            ->take(6)->values();
        $shares = $items->map(fn ($m) => max(0, (float) ($m['share_percent'] ?? 0)));
        $total = $shares->sum() ?: max(1, $items->count());

        // Les montants sont recalculés ici : leur somme est exactement le prix indiqué.
        $milestones = $items->map(function ($m, $i) use ($amount, $shares, $total, $days, $items) {
            $share = $shares[$i] ?: 1;

            return [
                'title' => Str::limit(trim($m['title']), 150, ''),
                'description' => is_string($m['description'] ?? null) ? Str::limit(trim($m['description']), 1000, '') : null,
                'amount' => $amount > 0 ? (int) floor($amount * $share / $total) : 0,
                'due_in_days' => $days > 0 ? max(1, min($days, (int) ($m['due_in_days'] ?? $days))) : max(1, (int) ($m['due_in_days'] ?? 1)),
            ];
        })->values()->all();

        if ($amount > 0 && $milestones !== []) {
            $milestones[count($milestones) - 1]['amount'] += $amount - array_sum(array_column($milestones, 'amount'));
            $milestones[count($milestones) - 1]['due_in_days'] = $days > 0 ? $days : $milestones[count($milestones) - 1]['due_in_days'];
        }

        return ApiResponse::success([
            'message' => Str::limit(trim((string) ($answer['message'] ?? '')), 5000, ''),
            'milestones' => $milestones,
            'warranty' => is_string($answer['warranty'] ?? null) ? Str::limit(trim($answer['warranty']), 2000, '') : null,
            'generated' => true,
        ], 'Proposition générée par l’IA : relisez, ajustez les montants et les délais avant d’envoyer.');
    }

    private function own(Request $request, Quote $quote): void
    {
        if ((int) $quote->provider_id !== (int) $request->user()->id) {
            throw new ApiException('Devis introuvable.', 'not_found', 404);
        }
    }

    private function client(Request $request, Quote $quote): void
    {
        if (! $quote->mission?->isManagedBy($request->user())) {
            throw new ApiException('Devis introuvable.', 'not_found', 404);
        }
    }

    private function load(Quote $quote): Quote
    {
        return $quote->load(['mission' => fn ($q) => $q->with(CatalogController::CARD_RELATIONS), 'contract']);
    }
}
