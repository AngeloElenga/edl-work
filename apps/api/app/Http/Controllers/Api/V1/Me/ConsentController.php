<?php

namespace App\Http\Controllers\Api\V1\Me;

use App\Enums\ConsentType;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\Consent\ConsentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ConsentController extends Controller
{
    public function __construct(private readonly ConsentService $consents) {}

    public function index(Request $request): JsonResponse
    {
        $latest = $this->consents->latest($request->user());

        $items = collect(ConsentType::cases())->map(function (ConsentType $type) use ($latest) {
            $last = $latest->get($type->value);
            $current = $type->currentVersion();

            return [
                'type' => $type->value,
                'label' => $type->label(),
                'required' => $type->isRequired(),
                'granted' => (bool) $last?->granted,
                'version' => $last?->version,
                'current_version' => $current,
                // Un document juridique mis à jour doit être accepté à nouveau.
                'needs_renewal' => $type->isRequired() && (! $last?->granted || ($current !== null && $last->version !== $current)),
                'updated_at' => $last?->created_at?->toIso8601String(),
            ];
        })->values();

        return ApiResponse::success($items);
    }

    public function update(Request $request, string $type): JsonResponse
    {
        $consentType = ConsentType::tryFrom($type) ?? abort(404);
        $request->validate(['granted' => ['required', 'boolean']]);

        $this->consents->record($request->user(), $consentType, $request->boolean('granted'), $request);

        return ApiResponse::success([
            'type' => $consentType->value,
            'granted' => $request->boolean('granted'),
        ], $request->boolean('granted') ? 'Consentement enregistré.' : 'Consentement retiré.');
    }
}
