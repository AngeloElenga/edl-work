<?php

namespace App\Http\Controllers\Api\V1\Trainings;

use App\Enums\EnrollmentStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Resources\Trainings\LearnerResource;
use App\Http\Responses\ApiResponse;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\LessonProgress;
use App\Models\QuizAttempt;
use App\Models\SessionAttendance;
use App\Models\User;
use App\Services\Trainings\CertificateService;
use App\Services\Trainings\EnrollmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Suivi des apprenants par l'organisme : inscrits, règlements, affectations internes, attestations. */
class LearnerManageController extends Controller
{
    public function __construct(
        private readonly EnrollmentService $enrollments,
        private readonly CertificateService $certificates,
    ) {}

    public function index(Request $request, Course $course): JsonResponse
    {
        $this->authorize('teach', $course);
        $request->validate([
            'status' => ['nullable', Rule::enum(EnrollmentStatus::class)],
            'payment_status' => ['nullable', Rule::enum(PaymentStatus::class)],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $enrollments = $course->enrollments()
            ->with(['user.profile', 'certificate'])
            ->withCount('attendances')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('payment_status'), fn ($q) => $q->where('payment_status', $request->string('payment_status')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.str_replace(['%', '_'], ['\%', '\_'], $request->string('q')).'%';
                $q->whereHas('user', fn ($u) => $u->where(fn ($w) => $w->where('first_name', 'like', $term)->orWhere('last_name', 'like', $term)->orWhere('edl_id', 'like', $term)));
            })
            ->orderByRaw("case status when 'pending_payment' then 0 when 'active' then 1 when 'completed' then 2 else 3 end")
            ->latest('enrolled_at')
            ->paginate(50);

        return LearnerResource::collection($enrollments)->response();
    }

    /** Détail du parcours d'un apprenant : leçons, quiz, présence, conditions d'attestation. */
    public function show(Enrollment $enrollment): JsonResponse
    {
        $course = $this->course($enrollment, 'teach');
        $enrollment->load(['user.profile', 'certificate'])->loadCount('attendances');

        $progress = LessonProgress::where('enrollment_id', $enrollment->id)->get()->keyBy('lesson_id');
        $attended = SessionAttendance::where('enrollment_id', $enrollment->id)->get()->keyBy('session_id');
        $lessons = $course->lessons()->get();
        $lessonIds = $lessons->pluck('public_id', 'id');

        return ApiResponse::success([
            'enrollment' => (new LearnerResource($enrollment))->resolve(),
            'lessons' => $lessons->map(fn ($lesson) => [
                'id' => $lesson->public_id,
                'title' => $lesson->title,
                'type' => $lesson->type->value,
                'is_final_exam' => $lesson->is_final_exam,
                'completed_at' => $progress->get($lesson->id)?->completed_at?->toIso8601String(),
                'best_score' => $progress->get($lesson->id)?->best_score,
                'attempts' => $progress->get($lesson->id)?->attempts ?? 0,
            ])->values(),
            'sessions' => $course->sessions()->get()->map(fn ($session) => [
                'id' => $session->public_id,
                'title' => $session->title,
                'starts_at' => $session->starts_at->toIso8601String(),
                'status' => $session->status->value,
                'present' => $attended->has($session->id),
                'method' => $attended->get($session->id)?->method,
            ])->values(),
            'last_attempts' => QuizAttempt::where('enrollment_id', $enrollment->id)->latest('id')->limit(10)->get()->map(fn (QuizAttempt $attempt) => [
                'lesson_id' => $lessonIds->get($attempt->lesson_id),
                'score' => $attempt->score,
                'passed' => $attempt->passed,
                'at' => $attempt->created_at?->toIso8601String(),
            ])->values(),
            'eligibility' => $this->certificates->eligibility($enrollment->setRelation('course', $course)),
        ]);
    }

    public function confirmPayment(Request $request, Enrollment $enrollment): JsonResponse
    {
        $this->course($enrollment, 'manage');
        $data = $request->validate(['reference' => ['nullable', 'string', 'max:100']], [], ['reference' => 'référence']);
        $this->enrollments->confirmPayment($enrollment->load('user'), $request->user(), $data['reference'] ?? null);

        return $this->present($enrollment, 'Règlement confirmé : l’apprenant a maintenant accès à la formation.');
    }

    public function waive(Request $request, Enrollment $enrollment): JsonResponse
    {
        $this->course($enrollment, 'manage');
        $reason = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:500']], [], ['reason' => 'motif'])['reason'];
        $this->enrollments->waive($enrollment->load('user'), $request->user(), $reason);

        return $this->present($enrollment, 'Inscription offerte : l’apprenant a maintenant accès à la formation.');
    }

    public function refunded(Request $request, Enrollment $enrollment): JsonResponse
    {
        $this->course($enrollment, 'manage');
        $data = $request->validate(['reference' => ['nullable', 'string', 'max:100']], [], ['reference' => 'référence']);
        $this->enrollments->markRefunded($enrollment->load('user'), $request->user(), $data['reference'] ?? null);

        return $this->present($enrollment, 'Remboursement enregistré.');
    }

    public function cancel(Request $request, Enrollment $enrollment): JsonResponse
    {
        $this->course($enrollment, 'manage');
        $reason = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']], [], ['reason' => 'motif'])['reason'];
        $this->enrollments->cancel($enrollment->load('user'), $request->user(), $reason);

        return $this->present($enrollment, $enrollment->payment_status === PaymentStatus::RefundDue
            ? 'Inscription annulée. Un remboursement est à effectuer.'
            : 'Inscription annulée.');
    }

    /** Formation interne : affectation à des membres avec échéance (§D.9). */
    public function assign(Request $request, Course $course): JsonResponse
    {
        $this->authorize('manage', $course);
        $data = $request->validate([
            'user_ids' => ['required', 'array', 'min:1', 'max:200'],
            'user_ids.*' => ['uuid'],
            'due_at' => ['nullable', 'date', 'after_or_equal:today'],
        ], [], ['due_at' => 'échéance']);

        if (! $course->isPublished()) {
            throw new ApiException('Publiez la formation avant d’y inscrire des membres.', 'course_not_published', 422);
        }

        $users = User::whereIn('public_id', $data['user_ids'])->get();
        $assigned = $users->map(fn (User $user) => $this->enrollments->assign($course, $request->user(), $user, $data['due_at'] ?? null));

        return ApiResponse::success(['assigned' => $assigned->count()], $assigned->count().' membre(s) inscrit(s) à la formation.');
    }

    public function issueCertificate(Request $request, Enrollment $enrollment): JsonResponse
    {
        $this->course($enrollment, 'manage');
        $certificate = $this->certificates->issueFor($enrollment->load('user'), $request->user());

        return ApiResponse::success(['code' => $certificate->code], 'Attestation délivrée.');
    }

    public function revokeCertificate(Request $request, string $code): JsonResponse
    {
        $certificate = Certificate::where('code', Certificate::normalizeCode($code))->with(['course', 'user', 'enrollment.course.organization'])->firstOrFail();
        $this->authorize('manage', $certificate->course);
        $reason = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']], [], ['reason' => 'motif'])['reason'];

        $this->certificates->revoke($certificate, $request->user(), $reason);

        return ApiResponse::success(['code' => $certificate->code, 'valid' => false], 'Attestation révoquée. La vérification publique l’indique désormais.');
    }

    private function course(Enrollment $enrollment, string $ability): Course
    {
        $course = $enrollment->course()->with('organization')->firstOrFail();
        $this->authorize($ability, $course);
        $enrollment->setRelation('course', $course);

        return $course;
    }

    private function present(Enrollment $enrollment, string $message): JsonResponse
    {
        $enrollment->refresh()->load(['user.profile', 'certificate'])->loadCount('attendances');

        return ApiResponse::success(new LearnerResource($enrollment), $message);
    }
}
