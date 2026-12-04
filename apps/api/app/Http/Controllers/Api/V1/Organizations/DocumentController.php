<?php

namespace App\Http\Controllers\Api\V1\Organizations;

use App\Enums\OrganizationDocumentType;
use App\Enums\VerificationStatus;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Resources\OrganizationDocumentResource;
use App\Http\Responses\ApiResponse;
use App\Models\Organization;
use App\Models\OrganizationDocument;
use App\Services\Organizations\VerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Justificatifs sur disque privé, et demande de vérification.
 */
class DocumentController extends Controller
{
    public function index(Organization $organization): JsonResponse
    {
        $this->authorize('downloadDocuments', $organization);

        return ApiResponse::success(OrganizationDocumentResource::collection($organization->documents()->latest('id')->get()));
    }

    public function store(Request $request, Organization $organization): JsonResponse
    {
        $this->authorize('manageDocuments', $organization);

        $request->validate([
            'type' => ['required', Rule::enum(OrganizationDocumentType::class)],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:'.(int) config('edl.organizations.document_max_kb')],
        ], [], ['file' => 'fichier', 'type' => 'type de document']);

        if ($organization->verification_status === VerificationStatus::Pending) {
            throw new ApiException('Une vérification est en cours : attendez la décision avant d’ajouter des documents.', 'verification_pending', 409);
        }

        $file = $request->file('file');
        $path = $file->storeAs('organizations/'.$organization->public_id, Str::random(40).'.'.$file->extension(), 'local');

        $document = $organization->documents()->create([
            'type' => $request->string('type')->toString(),
            'path' => $path,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'uploaded_by' => $request->user()->id,
        ]);

        return ApiResponse::created(new OrganizationDocumentResource($document->fresh()), 'Document ajouté.');
    }

    public function download(Organization $organization, int $document): StreamedResponse
    {
        $this->authorize('downloadDocuments', $organization);

        $model = $organization->documents()->findOrFail($document);

        return Storage::disk('local')->download($model->path, $model->original_name);
    }

    public function destroy(Organization $organization, int $document): JsonResponse
    {
        $this->authorize('manageDocuments', $organization);

        $model = $organization->documents()->findOrFail($document);

        if ($model->status === OrganizationDocument::STATUS_ACCEPTED || $organization->verification_status === VerificationStatus::Pending) {
            throw new ApiException('Ce document a été examiné ou est en cours d’examen : il ne peut pas être supprimé.', 'document_locked', 409);
        }

        Storage::disk('local')->delete($model->path);
        $model->delete();

        return ApiResponse::success(null, 'Document supprimé.');
    }

    public function requestVerification(Request $request, Organization $organization, VerificationService $verification): JsonResponse
    {
        $this->authorize('manageDocuments', $organization);

        $verification->request($organization, $request->user());

        return ApiResponse::success([
            'status' => $organization->verification_status->value,
            'level' => $organization->verification_level?->value,
        ], 'Demande de vérification envoyée. L’équipe EDL l’examinera.');
    }
}
