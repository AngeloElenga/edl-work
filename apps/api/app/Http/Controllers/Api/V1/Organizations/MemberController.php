<?php

namespace App\Http\Controllers\Api\V1\Organizations;

use App\Enums\OrganizationRole;
use App\Http\Controllers\Controller;
use App\Http\Resources\OrganizationMemberResource;
use App\Http\Responses\ApiResponse;
use App\Models\Organization;
use App\Models\User;
use App\Services\Organizations\OrganizationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MemberController extends Controller
{
    public function __construct(private readonly OrganizationService $service) {}

    public function index(Request $request, Organization $organization): JsonResponse
    {
        $this->authorize('viewInternal', $organization);

        $members = $organization->memberships()
            ->with('user.profile')
            ->get()
            ->sortByDesc(fn ($member) => $member->role->rank())
            ->values();

        return ApiResponse::success(OrganizationMemberResource::collection($members));
    }

    public function update(Request $request, Organization $organization, User $user): JsonResponse
    {
        $this->authorize('manageMembers', $organization);
        $request->validate(['role' => ['required', Rule::enum(OrganizationRole::class)->only(OrganizationRole::assignable())]]);

        $this->service->changeRole($organization, $request->user(), $user, OrganizationRole::from($request->string('role')->toString()));

        return ApiResponse::success(null, 'Rôle modifié.');
    }

    public function destroy(Request $request, Organization $organization, User $user): JsonResponse
    {
        $this->authorize('manageMembers', $organization);

        $this->service->remove($organization, $request->user(), $user);

        return ApiResponse::success(null, 'Membre retiré.');
    }

    /** Quitter une organisation (sauf le propriétaire). */
    public function leave(Request $request, Organization $organization): JsonResponse
    {
        $this->service->remove($organization, $request->user(), $request->user());

        return ApiResponse::success(null, 'Vous avez quitté l’organisation.');
    }

    public function transferOwnership(Request $request, Organization $organization): JsonResponse
    {
        $this->authorize('transferOwnership', $organization);
        $request->validate(['user_id' => ['required', 'uuid']]);

        $newOwner = User::where('public_id', $request->string('user_id'))->firstOrFail();
        $this->service->transferOwnership($organization, $request->user(), $newOwner);

        return ApiResponse::success(null, 'Propriété transférée. Vous êtes maintenant administrateur.');
    }
}
