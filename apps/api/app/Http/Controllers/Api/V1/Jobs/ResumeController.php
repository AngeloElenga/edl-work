<?php

namespace App\Http\Controllers\Api\V1\Jobs;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Resources\ResumeResource;
use App\Http\Responses\ApiResponse;
use App\Models\Application;
use App\Models\Resume;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * CV du candidat (disque privé). Un CV joint à une candidature en cours ne peut pas être supprimé.
 */
class ResumeController extends Controller
{
    private const MAX_RESUMES = 5;

    public function index(Request $request): JsonResponse
    {
        return ApiResponse::success(ResumeResource::collection($request->user()->resumes()->get()));
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
            'title' => ['nullable', 'string', 'max:100'],
        ], [], ['file' => 'CV']);

        $user = $request->user();

        if ($user->resumes()->count() >= self::MAX_RESUMES) {
            throw new ApiException('Vous avez atteint le nombre maximal de CV ('.self::MAX_RESUMES.'). Supprimez-en un.', 'resume_limit_reached', 422);
        }

        $file = $request->file('file');
        $path = $file->storeAs('resumes/'.$user->public_id, Str::random(40).'.'.$file->extension(), 'local');

        $resume = $user->resumes()->create([
            'title' => $request->input('title') ?: pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            'path' => $path,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'is_default' => ! $user->resumes()->exists(),
        ]);

        return ApiResponse::created(new ResumeResource($resume), 'CV ajouté.');
    }

    public function makeDefault(Request $request, int $resume): JsonResponse
    {
        $user = $request->user();
        $model = $user->resumes()->findOrFail($resume);

        DB::transaction(function () use ($user, $model) {
            Resume::where('user_id', $user->id)->update(['is_default' => false]);
            $model->forceFill(['is_default' => true])->save();
        });

        return ApiResponse::success(null, 'CV par défaut modifié.');
    }

    public function download(Request $request, int $resume): StreamedResponse
    {
        $model = $request->user()->resumes()->findOrFail($resume);

        return Storage::disk('local')->download($model->path, $model->original_name);
    }

    public function destroy(Request $request, int $resume): JsonResponse
    {
        $model = $request->user()->resumes()->findOrFail($resume);

        $inUse = Application::where('resume_id', $model->id)
            ->whereNotIn('status', ['hired', 'rejected', 'closed', 'withdrawn'])
            ->exists();

        if ($inUse) {
            throw new ApiException('Ce CV est joint à une candidature en cours : il ne peut pas être supprimé.', 'resume_in_use', 409);
        }

        Storage::disk('local')->delete($model->path);
        $model->delete();

        return ApiResponse::success(null, 'CV supprimé.');
    }
}
