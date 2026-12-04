<?php

namespace App\Http\Controllers\Api\V1\Organizations;

use App\Enums\OrganizationRole;
use App\Http\Controllers\Controller;
use App\Http\Resources\OrganizationInvitationResource;
use App\Http\Responses\ApiResponse;
use App\Models\Organization;
use App\Models\OrganizationInvitation;
use App\Rules\ValidIdentifier;
use App\Services\Organizations\OrganizationService;
use App\Support\Identifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InvitationController extends Controller
{
    public function __construct(private readonly OrganizationService $service) {}

    /** Côté organisation : invitations en attente. */
    public function index(Organization $organization): JsonResponse
    {
        $this->authorize('manageMembers', $organization);

        return ApiResponse::success(OrganizationInvitationResource::collection($organization->invitations()->pending()->latest('id')->get()));
    }

    public function store(Request $request, Organization $organization): JsonResponse
    {
        $this->authorize('manageMembers', $organization);
        $request->validate([
            'identifier' => ['required', 'string', 'max:191', new ValidIdentifier],
            'role' => ['required', Rule::enum(OrganizationRole::class)->only(OrganizationRole::assignable())],
        ]);

        $invitation = $this->service->invite(
            $organization,
            $request->user(),
            Identifier::parse($request->string('identifier')->toString()),
            OrganizationRole::from($request->string('role')->toString()),
        );

        return ApiResponse::created(new OrganizationInvitationResource($invitation), 'Invitation envoyée.');
    }

    public function destroy(Organization $organization, int $invitation): JsonResponse
    {
        $this->authorize('manageMembers', $organization);

        $organization->invitations()->pending()->findOrFail($invitation)->forceFill(['revoked_at' => now()])->save();

        return ApiResponse::success(null, 'Invitation annulée.');
    }

    /** Côté invité : invitations reçues sur ses coordonnées vérifiées. */
    public function mine(Request $request): JsonResponse
    {
        return ApiResponse::success(OrganizationInvitationResource::collection($this->service->pendingFor($request->user())));
    }

    public function accept(Request $request, int $invitation): JsonResponse
    {
        $model = OrganizationInvitation::with('organization')->findOrFail($invitation);
        $this->service->accept($model, $request->user());

        return ApiResponse::success(['organization' => $model->organization->public_id], 'Vous avez rejoint « '.$model->organization->name.' ».');
    }

    public function decline(Request $request, int $invitation): JsonResponse
    {
        $this->service->decline(OrganizationInvitation::findOrFail($invitation), $request->user());

        return ApiResponse::success(null, 'Invitation refusée.');
    }
}
