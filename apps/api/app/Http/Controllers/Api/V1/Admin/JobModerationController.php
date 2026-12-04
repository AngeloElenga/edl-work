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
}
