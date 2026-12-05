<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\OrganizationDetailResource;
use App\Http\Resources\OrganizationDocumentResource;
use App\Http\Responses\ApiResponse;
use App\Models\Organization;
use App\Services\Audit\AuditLogger;
use App\Services\Organizations\VerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Équipe EDL : file des vérifications (organizations.verify), suspension (organizations.manage).
 */
class OrganizationAdminController extends Controller
{
    public function verificationQueue(Request $request): JsonResponse
    {
        $request->validate(['status' => ['nullable', Rule::enum(VerificationStatus::class)]]);
        $status = $request->input('status', VerificationStatus::Pending->value);

        $organizations = Organization::query()
            ->where('verification_status', $status)
            ->with(['city', 'commune', 'quartier'])
            ->orderBy('verification_requested_at')
            ->paginate(20);

        return OrganizationDetailResource::collection($organizations)->response();
    }

    public function show(Request $request, Organization $organization): JsonResponse
    {
        return ApiResponse::success([
            'organization' => new OrganizationDetailResource($organization->load(['city', 'commune', 'quartier']), $request->user()),
            'documents' => OrganizationDocumentResource::collection($organization->documents()->latest('id')->get()),
        ]);
    }

    public function approve(Request $request, Organization $organization, VerificationService $verification): JsonResponse
    {
        $request->validate(['note' => ['nullable', 'string', 'max:1000']]);
        $verification->approve($organization, $request->user(), $request->input('note'));

        return ApiResponse::success(null, 'Organisation vérifiée.');
    }

    public function reject(Request $request, Organization $organization, VerificationService $verification): JsonResponse
    {
        $request->validate(['reason' => ['required', 'string', 'min:10', 'max:1000']], [], ['reason' => 'motif']);
        $verification->reject($organization, $request->user(), $request->string('reason')->toString());

        return ApiResponse::success(null, 'Vérification refusée. Le motif est visible par l’organisation.');
    }

    public function suspend(Request $request, Organization $organization, AuditLogger $audit): JsonResponse
    {
        $request->validate(['reason' => ['required', 'string', 'min:10', 'max:1000']], [], ['reason' => 'motif']);

        $organization->forceFill(['status' => Organization::STATUS_SUSPENDED])->save();
        $audit->log('organization.suspended', $organization, $request->user(), ['status' => 'active'], ['status' => 'suspended'], $request->string('reason')->toString());

        return ApiResponse::success(null, 'Organisation suspendue.');
    }

    public function reactivate(Request $request, Organization $organization, AuditLogger $audit): JsonResponse
    {
        $request->validate(['reason' => ['required', 'string', 'min:5', 'max:1000']], [], ['reason' => 'motif']);

        $organization->forceFill(['status' => Organization::STATUS_ACTIVE])->save();
        $audit->log('organization.reactivated', $organization, $request->user(), ['status' => 'suspended'], ['status' => 'active'], $request->string('reason')->toString());

        return ApiResponse::success(null, 'Organisation réactivée.');
    }
}
