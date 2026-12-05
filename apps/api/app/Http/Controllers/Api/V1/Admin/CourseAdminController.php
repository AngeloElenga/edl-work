<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\CourseStatus;
use App\Exceptions\ApiException;
use App\Http\Controllers\Api\V1\Trainings\CourseController;
use App\Http\Controllers\Controller;
use App\Http\Resources\Trainings\CourseManageResource;
use App\Http\Responses\ApiResponse;
use App\Models\Course;
use App\Models\CourseReview;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Modération des formations et des avis (permission content.moderate). */
class CourseAdminController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'status' => ['nullable', Rule::enum(CourseStatus::class)],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $courses = CourseController::withCard(Course::query())
            ->withCount(['enrollments'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')), fn ($q) => $q->where('status', '!=', CourseStatus::Draft->value))
            ->when($request->filled('q'), fn ($q) => $q->where('title', 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], $request->string('q')).'%'))
            ->latest('id')
            ->paginate(25);

        return CourseManageResource::collection($courses)->response();
    }

    public function suspend(Request $request, Course $course): JsonResponse
    {
        $reason = $request->validate(['reason' => ['required', 'string', 'min:10', 'max:1000']], [], ['reason' => 'motif'])['reason'];

        if ($course->status === CourseStatus::Suspended) {
            throw new ApiException('Cette formation est déjà suspendue.', 'invalid_status', 422);
        }

        $previous = $course->status;
        $course->forceFill(['status' => CourseStatus::Suspended, 'moderation_reason' => $reason])->save();
        $this->audit->log('course.suspended', $course, $request->user(), ['status' => $previous->value], ['status' => 'suspended'], $reason);

        return ApiResponse::success(null, 'Formation suspendue : elle n’apparaît plus au catalogue.');
    }

    public function restore(Request $request, Course $course): JsonResponse
    {
        $reason = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:1000']], [], ['reason' => 'motif'])['reason'];

        if ($course->status !== CourseStatus::Suspended) {
            throw new ApiException('Cette formation n’est pas suspendue.', 'invalid_status', 422);
        }

        $course->forceFill(['status' => $course->published_at ? CourseStatus::Published : CourseStatus::Draft, 'moderation_reason' => null])->save();
        $this->audit->log('course.restored', $course, $request->user(), ['status' => 'suspended'], ['status' => $course->status->value], $reason);

        return ApiResponse::success(null, 'Formation rétablie.');
    }

    public function hideReview(Request $request, CourseReview $review): JsonResponse
    {
        $reason = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']], [], ['reason' => 'motif'])['reason'];

        $review->forceFill(['hidden_at' => $review->hidden_at ? null : now()])->save();
        $this->audit->log($review->hidden_at ? 'course_review.hidden' : 'course_review.shown', $review, $request->user(), reason: $reason);

        return ApiResponse::success(['hidden' => $review->hidden_at !== null], $review->hidden_at ? 'Avis masqué.' : 'Avis de nouveau visible.');
    }
}
