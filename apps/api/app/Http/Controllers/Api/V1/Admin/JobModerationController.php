<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\JobStatus;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\JobOffer;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Modération des offres (permission jobs.moderate) : suspension motivée et rétablissement. */
class JobModerationController extends Controller
{
    public function suspend(Request $request, JobOffer $job, AuditLogger $audit): JsonResponse
    {
        $request->validate(['reason' => ['required', 'string', 'min:10', 'max:1000']], [], ['reason' => 'motif']);

        $previous = $job->status;
        $job->forceFill(['status' => JobStatus::Suspended, 'moderation_reason' => $request->string('reason')->toString()])->save();
        $audit->log('job.suspended', $job, $request->user(), ['status' => $previous->value], ['status' => 'suspended'], $request->string('reason')->toString());

        return ApiResponse::success(null, 'Offre suspendue.');
    }

    public function restore(Request $request, JobOffer $job, AuditLogger $audit): JsonResponse
    {
        if ($job->status !== JobStatus::Suspended) {
            throw new ApiException('Cette offre n’est pas suspendue.', 'invalid_status', 422);
        }

        $request->validate(['reason' => ['required', 'string', 'min:5', 'max:1000']], [], ['reason' => 'motif']);

        $job->forceFill(['status' => JobStatus::Published, 'moderation_reason' => null])->save();
        $audit->log('job.restored', $job, $request->user(), ['status' => 'suspended'], ['status' => 'published'], $request->string('reason')->toString());

        return ApiResponse::success(null, 'Offre rétablie.');
    }

    /** Offres publiées signalées par l'examen automatique (règles et IA), à vérifier par un humain. */
    public function reviewQueue(Request $request): JsonResponse
    {
        $request->validate(['risk' => ['nullable', 'in:medium,high']]);

        $jobs = JobOffer::query()
            ->whereIn('review_risk', $request->filled('risk') ? [$request->string('risk')->toString()] : ['medium', 'high'])
            ->where('status', JobStatus::Published->value)
            ->with('organization')
            ->orderByRaw("review_risk = 'high' desc")
            ->latest('reviewed_at')
            ->paginate(25);

        return response()->json([
            'data' => collect($jobs->items())->map(fn (JobOffer $job) => [
                'id' => $job->public_id,
                'slug' => $job->slug,
                'title' => $job->title,
                'organization' => ['id' => $job->organization->public_id, 'name' => $job->organization->name],
                'risk' => $job->review_risk,
                'reasons' => $job->review_reasons ?? [],
                'reviewed_at' => $job->reviewed_at?->toIso8601String(),
                'published_at' => $job->published_at?->toIso8601String(),
            ])->values(),
            'meta' => ['current_page' => $jobs->currentPage(), 'last_page' => $jobs->lastPage(), 'total' => $jobs->total()],
        ]);
    }

    /** Un modérateur a vérifié l'offre et la juge correcte. */
    public function clearReview(Request $request, JobOffer $job, AuditLogger $audit): JsonResponse
    {
        $request->validate(['reason' => ['required', 'string', 'min:5', 'max:1000']], [], ['reason' => 'motif']);

        $previous = $job->review_risk;
        $job->forceFill(['review_risk' => 'low', 'review_reasons' => null, 'reviewed_at' => now()])->save();
        $audit->log('job.review_cleared', $job, $request->user(), ['risk' => $previous], ['risk' => 'low'], $request->string('reason')->toString());

        return ApiResponse::success(null, 'Offre vérifiée.');
    }
}
