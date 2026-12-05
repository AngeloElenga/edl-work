<?php

namespace App\Http\Controllers\Api\V1\Organizations;

use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\OrganizationRequest;
use App\Http\Resources\OrganizationDetailResource;
use App\Http\Resources\OrganizationResource;
use App\Http\Responses\ApiResponse;
use App\Models\Organization;
use App\Services\Audit\AuditLogger;
use App\Services\Organizations\OrganizationService;
use App\Services\Organizations\VerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrganizationController extends Controller
{
    /** Annuaire public des organisations actives. */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'sector' => ['nullable', Rule::in(array_keys(config('edl.organizations.sectors')))],
            'city_id' => ['nullable', 'integer'],
            'commune_id' => ['nullable', 'integer'],
            'type' => ['nullable', Rule::in(['company', 'training_organization'])],
            'verified' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $organizations = Organization::query()
            ->where('status', Organization::STATUS_ACTIVE)
            ->when($request->filled('q'), fn ($query) => $query->where('name', 'like', '%'.addcslashes($request->string('q'), '%_').'%'))
            ->when($request->filled('sector'), fn ($query) => $query->where('sector', $request->string('sector')))
            ->when($request->filled('city_id'), fn ($query) => $query->where('city_id', $request->integer('city_id')))
            ->when($request->filled('commune_id'), fn ($query) => $query->where('commune_id', $request->integer('commune_id')))
            ->when($request->filled('type'), fn ($query) => $query->where('type', $request->string('type')))
            ->when($request->boolean('verified'), fn ($query) => $query->where('verification_status', VerificationStatus::Verified->value))
            ->with(['city', 'commune', 'quartier'])
            // Les organisations vérifiées d'abord, puis par nom.
            ->orderByRaw('verification_status = ? desc', [VerificationStatus::Verified->value])
            ->orderBy('name')
            ->paginate($request->integer('per_page', 20));

        return OrganizationResource::collection($organizations)->response();
    }

    public function show(string $slug): JsonResponse
    {
        $organization = Organization::where('slug', $slug)
            ->where('status', Organization::STATUS_ACTIVE)
            ->with(['city', 'commune', 'quartier'])
            ->firstOrFail();

        return ApiResponse::success(new OrganizationResource($organization));
    }

    public function store(OrganizationRequest $request, OrganizationService $service): JsonResponse
    {
        $organization = $service->create($request->user(), $request->validated());

        return ApiResponse::created(new OrganizationDetailResource($organization->fresh(['city', 'commune', 'quartier']), $request->user()), 'Organisation créée.');
    }

    /** Vue interne (membres et équipe de vérification). */
    public function internal(Request $request, Organization $organization): JsonResponse
    {
        $this->authorize('viewInternal', $organization);

        return ApiResponse::success(new OrganizationDetailResource($organization->load(['city', 'commune', 'quartier']), $request->user()));
    }

    public function update(OrganizationRequest $request, Organization $organization, VerificationService $verification, AuditLogger $audit): JsonResponse
    {
        $this->authorize('update', $organization);

        $before = $organization->only(array_keys($request->validated()));
        $organization->fill($request->validated());

        if ($organization->isDirty('commune_id') && ! $request->has('quartier_id')) {
            $organization->quartier_id = null;
        }

        $organization->save();
        $audit->log('organization.updated', $organization, $request->user(), $before, $organization->only(array_keys($request->validated())));
        $verification->invalidateIfLegalDataChanged($organization, $request->user());

        return ApiResponse::success(new OrganizationDetailResource($organization->fresh(['city', 'commune', 'quartier']), $request->user()), 'Organisation mise à jour.');
    }

    public function destroy(Request $request, Organization $organization, AuditLogger $audit): JsonResponse
    {
        $this->authorize('delete', $organization);

        $request->validate(['name_confirmation' => ['required', 'string']]);

        if ($request->string('name_confirmation')->toString() !== $organization->name) {
            return ApiResponse::error('Saisissez exactement le nom de l’organisation pour confirmer.', 'confirmation_mismatch', 422);
        }

        $audit->log('organization.deleted', $organization, $request->user());
        $organization->delete();

        return ApiResponse::success(null, 'Organisation supprimée.');
    }

    /** Organisations dont l'utilisateur est membre, avec son rôle. */
    public function mine(Request $request): JsonResponse
    {
        $organizations = $request->user()->organizations()->with(['city', 'commune', 'quartier'])->orderBy('name')->get();

        return ApiResponse::success($organizations->map(fn (Organization $organization) => [
            ...(new OrganizationResource($organization))->resolve($request),
            'my_role' => $organization->pivot->role->value,
            'my_role_label' => $organization->pivot->role->label(),
        ]));
    }
}
