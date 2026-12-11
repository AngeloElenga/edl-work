<?php

namespace App\Http\Controllers\Api\V1\Marketplace;

use App\Enums\DisputeReason;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Resources\Marketplace\DisputeResource;
use App\Http\Responses\ApiResponse;
use App\Models\Contract;
use App\Models\Dispute;
use App\Models\DisputeMessage;
use App\Services\Marketplace\DisputeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Litiges vus par les parties (cahier §C.6). La médiation passe par l'administration. */
class DisputeController extends Controller
{
    public const RELATIONS = ['contract.client.profile', 'contract.provider.profile', 'contract.organization', 'opener', 'mediator', 'milestone', 'messages.author.profile'];

    public const FILE_RULE = ['nullable', 'file', 'max:10240', 'mimes:pdf,doc,docx,xls,xlsx,odt,txt,jpg,jpeg,png,webp,mp4,mp3,m4a,ogg,zip'];

    public function __construct(private readonly DisputeService $disputes) {}

    public function store(Request $request, Contract $contract): JsonResponse
    {
        $this->party($request, $contract);
        $data = $request->validate([
            'reason' => ['required', Rule::enum(DisputeReason::class)],
            'description' => ['required', 'string', 'min:30', 'max:5000'],
            'desired_outcome' => ['required', 'string', 'min:10', 'max:2000'],
            'milestone_id' => ['nullable', 'uuid'],
            'evidence' => self::FILE_RULE,
        ], [], ['reason' => 'motif', 'description' => 'description', 'desired_outcome' => 'solution souhaitée', 'evidence' => 'preuve']);

        $milestone = isset($data['milestone_id']) ? $contract->milestones()->where('public_id', $data['milestone_id'])->firstOrFail() : null;
        $dispute = $this->disputes->open($contract, $request->user(), [
            'reason' => $data['reason'],
            'description' => $data['description'],
            'desired_outcome' => $data['desired_outcome'],
        ], $milestone, $request->file('evidence'));

        return ApiResponse::created(new DisputeResource($dispute->load(self::RELATIONS)), 'Litige ouvert. L’autre partie et l’équipe EDL sont prévenues.');
    }

    /** Le litige en cours ou le plus récent d'un contrat. */
    public function show(Request $request, Contract $contract): JsonResponse
    {
        $this->party($request, $contract);
        $dispute = $contract->disputes()->first();

        return ApiResponse::success($dispute ? new DisputeResource($dispute->load(self::RELATIONS)) : null);
    }

    public function message(Request $request, Dispute $dispute): JsonResponse
    {
        $this->party($request, $dispute->contract);
        $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:5000'],
            'file' => self::FILE_RULE,
        ], [], ['body' => 'message', 'file' => 'preuve']);

        $this->disputes->message($dispute, $request->user(), $request->string('body')->toString(), $request->file('file'), false);

        return ApiResponse::success(new DisputeResource($dispute->fresh()->load(self::RELATIONS)), 'Message ajouté au litige.');
    }

    public function withdraw(Request $request, Dispute $dispute): JsonResponse
    {
        $this->party($request, $dispute->contract);
        $this->disputes->withdraw($dispute, $request->user());

        return ApiResponse::success(new DisputeResource($dispute->fresh()->load(self::RELATIONS)), 'Litige retiré : le contrat reprend.');
    }

    public function file(Request $request, Dispute $dispute, DisputeMessage $message): StreamedResponse
    {
        $user = $request->user();
        abort_unless($dispute->contract->isParty($user) || $user->can('disputes.handle'), 404);
        abort_unless((int) $message->dispute_id === (int) $dispute->id && $message->file_path, 404);

        return self::stream($message->file_path, $message->file_name);
    }

    public static function stream(string $path, string $name): StreamedResponse
    {
        if (! Storage::disk('local')->exists($path)) {
            throw new ApiException('Document introuvable.', 'not_found', 404);
        }

        return Storage::disk('local')->download($path, $name, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    private function party(Request $request, Contract $contract): void
    {
        if (! $contract->isParty($request->user())) {
            throw new ApiException('Litige introuvable.', 'not_found', 404);
        }
    }
}
