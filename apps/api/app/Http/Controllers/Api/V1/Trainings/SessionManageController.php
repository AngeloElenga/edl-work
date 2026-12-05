<?php

namespace App\Http\Controllers\Api\V1\Trainings;

use App\Enums\EnrollmentStatus;
use App\Enums\SessionStatus;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Trainings\SessionRequest;
use App\Http\Resources\Trainings\SessionResource;
use App\Http\Responses\ApiResponse;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\Enrollment;
use App\Notifications\TrainingNotification;
use App\Services\Audit\AuditLogger;
use App\Services\Trainings\AttendanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Séances (§D.4, §D.5) et présence (§G.3) côté organisme. */
class SessionManageController extends Controller
{
    private const RELATIONS = ['city', 'commune', 'quartier'];

    public function __construct(private readonly AttendanceService $attendance, private readonly AuditLogger $audit) {}

    public function index(Course $course): JsonResponse
    {
        $this->authorize('teach', $course);

        $sessions = $course->sessions()->with(self::RELATIONS)->withCount('attendances')->get();

        return ApiResponse::success($sessions->map(fn ($session) => (new SessionResource($session))->withLink()->resolve()));
    }

    public function store(SessionRequest $request, Course $course): JsonResponse
    {
        $this->authorize('editContent', $course);

        if (! $course->hasSessions()) {
            throw new ApiException('Une formation en ligne n’a pas de séance : passez-la en « mixte » pour en ajouter.', 'online_course', 422);
        }

        $session = new CourseSession($request->validated());
        $session->course()->associate($course)->save();

        return ApiResponse::created((new SessionResource($session->load(self::RELATIONS)))->withLink(), 'Séance ajoutée.');
    }

    public function update(SessionRequest $request, CourseSession $session): JsonResponse
    {
        $this->authorize('editContent', $session->course);

        if (! $session->isActive() || $session->ends_at->isPast()) {
            throw new ApiException('Une séance passée ou annulée ne se modifie plus.', 'invalid_status', 422);
        }

        $before = $session->only(['starts_at', 'ends_at', 'address', 'commune_id', 'city_id', 'mode']);
        $session->fill($request->validated())->save();

        if ($session->wasChanged(['starts_at', 'ends_at'])) {
            // Nouvel horaire : nouveau rappel.
            $session->forceFill(['reminder_sent_at' => null])->save();
        }

        $this->audit->log('session.updated', $session, oldValues: array_map(fn ($v) => (string) $v, $before));

        return ApiResponse::success((new SessionResource($session->load(self::RELATIONS)))->withLink(), 'Séance mise à jour.');
    }

    public function cancel(Request $request, CourseSession $session): JsonResponse
    {
        $this->authorize('editContent', $session->course);
        $reason = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']], [], ['reason' => 'motif'])['reason'];

        if (! $session->isActive() || $session->ends_at->isPast()) {
            throw new ApiException('Cette séance ne peut plus être annulée.', 'invalid_status', 422);
        }

        $session->forceFill(['status' => SessionStatus::Cancelled, 'cancel_reason' => $reason])->save();
        $this->audit->log('session.cancelled', $session, reason: $reason);

        $session->course->enrollments()->where('status', EnrollmentStatus::Active->value)->with(['user', 'course.organization'])->get()
            ->each(fn (Enrollment $enrollment) => $enrollment->user->notify(new TrainingNotification($enrollment, TrainingNotification::SESSION_CANCELLED, $session)));

        return ApiResponse::success((new SessionResource($session->load(self::RELATIONS)))->withLink(), 'Séance annulée. Les inscrits sont prévenus.');
    }

    /** Liste d'appel : inscrits de la formation et présence à cette séance. */
    public function roster(CourseSession $session): JsonResponse
    {
        $this->authorize('teach', $session->course);

        $present = $session->attendances()->get()->keyBy('enrollment_id');
        $enrollments = $session->course->enrollments()
            ->whereIn('status', [EnrollmentStatus::Active->value, EnrollmentStatus::Completed->value])
            ->with('user.profile')->orderBy('enrolled_at')->get();

        return ApiResponse::success([
            'session' => (new SessionResource($session->load(self::RELATIONS)))->withLink()->resolve(),
            'learners' => $enrollments->map(fn (Enrollment $enrollment) => [
                'enrollment_id' => $enrollment->public_id,
                'edl_id' => $enrollment->user->edl_id,
                'full_name' => $enrollment->user->full_name,
                'avatar_url' => $enrollment->user->profile?->avatarUrl(),
                'present' => $present->has($enrollment->id),
                'checked_in_at' => $present->get($enrollment->id)?->checked_in_at?->toIso8601String(),
                'method' => $present->get($enrollment->id)?->method,
            ])->values(),
            'present_count' => $present->count(),
        ]);
    }

    public function mark(Request $request, CourseSession $session): JsonResponse
    {
        $this->authorize('teach', $session->course);
        $data = $request->validate(['enrollment_id' => ['required', 'uuid'], 'present' => ['required', 'boolean']]);

        $enrollment = Enrollment::where('public_id', $data['enrollment_id'])->where('course_id', $session->course_id)->firstOrFail();
        $this->attendance->mark($session, $enrollment, $request->user(), (bool) $data['present']);

        return ApiResponse::success(['present' => (bool) $data['present']], $data['present'] ? 'Présence enregistrée.' : 'Présence retirée.');
    }

    public function checkIn(Request $request): JsonResponse
    {
        $data = $request->validate(['token' => ['required', 'string', 'max:1000']]);
        $attendance = $this->attendance->checkIn($data['token'], $request->user());
        $enrollment = $attendance->enrollment()->with('user.profile')->first();

        return ApiResponse::success([
            'full_name' => $enrollment->user->full_name,
            'edl_id' => $enrollment->user->edl_id,
            'avatar_url' => $enrollment->user->profile?->avatarUrl(),
            'checked_in_at' => $attendance->checked_in_at->toIso8601String(),
        ], 'Présence enregistrée : '.$enrollment->user->full_name.'.');
    }
}
