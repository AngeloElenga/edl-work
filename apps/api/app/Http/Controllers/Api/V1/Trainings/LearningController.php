<?php

namespace App\Http\Controllers\Api\V1\Trainings;

use App\Enums\EnrollmentStatus;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Resources\Trainings\CertificateResource;
use App\Http\Resources\Trainings\EnrollmentResource;
use App\Http\Resources\Trainings\LessonOutlineResource;
use App\Http\Resources\Trainings\LessonResource;
use App\Http\Resources\Trainings\SessionResource;
use App\Http\Responses\ApiResponse;
use App\Models\Course;
use App\Models\CourseReview;
use App\Models\CourseSession;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\SessionAttendance;
use App\Services\Trainings\AttendanceService;
use App\Services\Trainings\CertificateService;
use App\Services\Trainings\EnrollmentService;
use App\Services\Trainings\ProgressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Espace de l'apprenant : inscriptions, contenu, quiz, présence, attestations, avis (§D.1–D.8). */
class LearningController extends Controller
{
    public function __construct(
        private readonly EnrollmentService $enrollments,
        private readonly ProgressService $progress,
        private readonly CertificateService $certificates,
        private readonly AttendanceService $attendance,
    ) {}

    public function enroll(Request $request, string $courseId): JsonResponse
    {
        $course = Course::where('public_id', $courseId)->with('organization')->firstOrFail();
        $enrollment = $this->enrollments->enroll($course, $request->user());

        $message = $enrollment->status === EnrollmentStatus::PendingPayment
            ? 'Inscription enregistrée. L’accès s’ouvre dès que l’organisme confirme votre règlement.'
            : 'Vous êtes inscrit. Bonne formation !';

        return ApiResponse::created(new EnrollmentResource($this->loadEnrollment($enrollment)), $message);
    }

    public function index(Request $request): JsonResponse
    {
        $request->validate(['state' => ['nullable', Rule::in(['active', 'completed', 'all'])]]);

        $query = $request->user()->enrollments()
            ->with(['course' => fn ($q) => CourseController::withCard($q->withTrashed()), 'certificate'])
            ->latest('enrolled_at');

        match ($request->input('state', 'all')) {
            'active' => $query->whereIn('status', [EnrollmentStatus::Active->value, EnrollmentStatus::PendingPayment->value]),
            'completed' => $query->where('status', EnrollmentStatus::Completed->value),
            default => $query->where('status', '!=', EnrollmentStatus::Cancelled->value),
        };

        return EnrollmentResource::collection($query->paginate(20))->response();
    }

    /** Tableau de bord d'une formation suivie : programme, progression, séances, conditions d'attestation. */
    public function show(Request $request, string $enrollmentId): JsonResponse
    {
        $enrollment = $this->mine($request, $enrollmentId);
        $course = $enrollment->course;
        $course->load(['sections', 'lessons', 'sessions' => fn ($q) => $q->with(['city', 'commune', 'quartier'])]);

        $progress = LessonProgress::where('enrollment_id', $enrollment->id)->get()->keyBy('lesson_id');
        $attended = SessionAttendance::where('enrollment_id', $enrollment->id)->pluck('checked_in_at', 'session_id');
        $access = $enrollment->grantsAccess();

        return ApiResponse::success([
            'enrollment' => (new EnrollmentResource($enrollment))->resolve($request),
            'payment_instructions' => $enrollment->status === EnrollmentStatus::PendingPayment
                ? 'Réglez '.number_format((int) $enrollment->amount, 0, ',', ' ').' '.$enrollment->currency?->value.' directement auprès de '.$course->organization->name.'. Le contenu s’ouvre dès que l’organisme confirme votre règlement.'
                : null,
            'sections' => $course->sections->map(fn ($section) => ['id' => $section->id, 'title' => $section->title])->values(),
            'lessons' => $course->lessons->map(fn (Lesson $lesson) => [
                ...(new LessonOutlineResource($lesson))->resolve($request),
                'completed' => (bool) $progress->get($lesson->id)?->completed_at,
                'best_score' => $progress->get($lesson->id)?->best_score,
                'locked' => ! $access && ! $lesson->is_preview,
            ])->values(),
            'sessions' => $course->sessions->map(fn (CourseSession $session) => [
                ...(new SessionResource($session))->withLink($access)->resolve($request),
                'attended' => $attended->has($session->id),
            ])->values(),
            'eligibility' => $this->certificates->eligibility($enrollment),
            'certificate_type' => $course->certificate_type->value,
            'certificate_rule' => $course->certificate_type->rule(),
            'my_review' => CourseReview::where('course_id', $course->id)->where('user_id', $request->user()->id)->first(['rating', 'comment']),
            'can_review' => $this->canReview($enrollment),
        ]);
    }

    public function lesson(Request $request, string $enrollmentId, string $lessonId): JsonResponse
    {
        $enrollment = $this->mine($request, $enrollmentId);
        $lesson = $this->lessonOf($enrollment, $lessonId);

        if (! $enrollment->grantsAccess() && ! $lesson->is_preview) {
            throw new ApiException('Le contenu sera accessible dès que l’organisme aura confirmé votre inscription.', 'no_access', 403);
        }

        $progress = LessonProgress::where('enrollment_id', $enrollment->id)->where('lesson_id', $lesson->id)->first();
        $resource = new LessonResource($lesson->load('questions')->setRelation('course', $enrollment->course));
        $resource->fileUrl = $lesson->file_path ? "/me/enrollments/{$enrollment->public_id}/lessons/{$lesson->public_id}/file" : null;
        $resource->progress = [
            'completed' => (bool) $progress?->completed_at,
            'best_score' => $progress?->best_score,
            'attempts' => $progress?->attempts ?? 0,
        ];

        return ApiResponse::success($resource);
    }

    public function lessonFile(Request $request, string $enrollmentId, string $lessonId): StreamedResponse
    {
        $enrollment = $this->mine($request, $enrollmentId);
        $lesson = $this->lessonOf($enrollment, $lessonId);

        if ((! $enrollment->grantsAccess() && ! $lesson->is_preview) || ! $lesson->file_path) {
            throw new ApiException('Document introuvable.', 'not_found', 404);
        }

        return self::streamLessonFile($lesson);
    }

    public function complete(Request $request, string $enrollmentId, string $lessonId): JsonResponse
    {
        $enrollment = $this->mine($request, $enrollmentId);
        $this->progress->completeLesson($enrollment, $this->lessonOf($enrollment, $lessonId));

        return ApiResponse::success($this->summary($enrollment), 'Leçon terminée.');
    }

    public function attempt(Request $request, string $enrollmentId, string $lessonId): JsonResponse
    {
        $data = $request->validate([
            'answers' => ['required', 'array', 'max:200'],
            'answers.*' => ['array', 'max:20'],
            'answers.*.*' => ['integer', 'min:0', 'max:19'],
        ]);

        $enrollment = $this->mine($request, $enrollmentId);
        $result = $this->progress->submitQuiz($enrollment, $this->lessonOf($enrollment, $lessonId), $data['answers']);

        return ApiResponse::success([...$result, ...$this->summary($enrollment)], $result['passed'] ? 'Quiz réussi.' : 'Quiz non réussi : vous pouvez réessayer.');
    }

    public function qr(Request $request, string $enrollmentId, string $sessionId): JsonResponse
    {
        $enrollment = $this->mine($request, $enrollmentId);
        $session = CourseSession::where('public_id', $sessionId)->where('course_id', $enrollment->course_id)->firstOrFail();

        return ApiResponse::success($this->attendance->token($enrollment, $session));
    }

    public function cancel(Request $request, string $enrollmentId): JsonResponse
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);
        $enrollment = $this->mine($request, $enrollmentId);
        $this->enrollments->cancel($enrollment, null, $data['reason'] ?? null);

        $message = $enrollment->payment_status->value === 'refund_due'
            ? 'Inscription annulée. L’organisme a été informé qu’un remboursement est à effectuer.'
            : 'Inscription annulée.';

        return ApiResponse::success(new EnrollmentResource($this->loadEnrollment($enrollment)), $message);
    }

    public function review(Request $request, string $enrollmentId): JsonResponse
    {
        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        $enrollment = $this->mine($request, $enrollmentId);
        if (! $this->canReview($enrollment)) {
            throw new ApiException('Vous pourrez donner votre avis après avoir suivi une partie de la formation.', 'cannot_review', 422);
        }

        $review = CourseReview::where('course_id', $enrollment->course_id)->where('user_id', $request->user()->id)->first()
            ?? (new CourseReview)->forceFill(['course_id' => $enrollment->course_id, 'user_id' => $request->user()->id]);
        $review->fill($data)->save();

        return ApiResponse::success(['rating' => $review->rating, 'comment' => $review->comment], 'Merci pour votre avis.');
    }

    public function certificates(Request $request): JsonResponse
    {
        $certificates = $request->user()->certificates()->with('organization')->latest('issued_at')->get();

        return ApiResponse::success(CertificateResource::collection($certificates));
    }

    public static function streamLessonFile(Lesson $lesson): StreamedResponse
    {
        if (! Storage::disk('local')->exists($lesson->file_path)) {
            throw new ApiException('Document introuvable.', 'not_found', 404);
        }

        return Storage::disk('local')->download($lesson->file_path, $lesson->file_name, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function mine(Request $request, string $enrollmentId): Enrollment
    {
        $enrollment = Enrollment::where('public_id', $enrollmentId)->where('user_id', $request->user()->id)->first()
            ?? throw new ApiException('Inscription introuvable.', 'not_found', 404);

        return $this->loadEnrollment($enrollment);
    }

    private function loadEnrollment(Enrollment $enrollment): Enrollment
    {
        return $enrollment->load(['course' => fn ($q) => CourseController::withCard($q->withTrashed()), 'certificate', 'user']);
    }

    private function lessonOf(Enrollment $enrollment, string $lessonId): Lesson
    {
        return Lesson::where('public_id', $lessonId)->where('course_id', $enrollment->course_id)->first()
            ?? throw new ApiException('Leçon introuvable.', 'not_found', 404);
    }

    /** Avis : après une partie significative de la formation (moitié du contenu ou une séance suivie). */
    private function canReview(Enrollment $enrollment): bool
    {
        if ($enrollment->status === EnrollmentStatus::Completed) {
            return true;
        }

        return $enrollment->status === EnrollmentStatus::Active
            && ($enrollment->progress_percent >= 50 || SessionAttendance::where('enrollment_id', $enrollment->id)->exists());
    }

    private function summary(Enrollment $enrollment): array
    {
        $enrollment->refresh()->load('certificate');

        return [
            'progress_percent' => $enrollment->progress_percent,
            'enrollment_status' => $enrollment->status->value,
            'certificate' => $enrollment->certificate ? ['code' => $enrollment->certificate->code] : null,
        ];
    }
}
