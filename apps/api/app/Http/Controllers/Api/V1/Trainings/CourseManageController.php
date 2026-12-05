<?php

namespace App\Http\Controllers\Api\V1\Trainings;

use App\Enums\CourseFormat;
use App\Enums\CourseStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\PaymentStatus;
use App\Enums\SessionStatus;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Trainings\CourseRequest;
use App\Http\Resources\Trainings\CourseManageResource;
use App\Http\Responses\ApiResponse;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Organization;
use App\Models\Skill;
use App\Models\User;
use App\Notifications\TrainingNotification;
use App\Services\Audit\AuditLogger;
use App\Services\Trainings\CertificateService;
use App\Services\Trainings\EnrollmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Gestion des formations par leur organisation (§D.6 tableau formateur).
 * Cycle : brouillon → publiée → archivée ; annulation possible (inscrits prévenus, remboursements à effectuer).
 */
class CourseManageController extends Controller
{
    public const RELATIONS = ['organization', 'category', 'nextSessions.city', 'skills', 'instructors'];

    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request, Organization $organization): JsonResponse
    {
        abort_unless($organization->roleOf($request->user()) !== null, 403);
        $request->validate(['status' => ['nullable', Rule::enum(CourseStatus::class)]]);

        $user = $request->user();
        $teachingOnly = ! $organization->hasRole($user, \App\Enums\OrganizationRole::Recruiter);

        $courses = CourseController::withCard($organization->courses()->getQuery())
            ->with(['skills', 'instructors'])
            ->withCount(['lessons', 'sessions', 'enrollments' => fn ($q) => $q->where('status', '!=', EnrollmentStatus::Cancelled->value), 'pendingEnrollments'])
            // Un simple membre ne voit que les formations dont il est formateur.
            ->when($teachingOnly, fn ($q) => $q->whereHas('instructors', fn ($i) => $i->whereKey($user->id)))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->latest('id')
            ->paginate(20);

        return CourseManageResource::collection($courses)->response();
    }

    /** Formations que la personne anime ou gère, toutes organisations confondues (espace du formateur). */
    public function teaching(Request $request): JsonResponse
    {
        $user = $request->user();
        $managed = $user->organizations()
            ->wherePivotIn('role', [\App\Enums\OrganizationRole::Owner->value, \App\Enums\OrganizationRole::Admin->value, \App\Enums\OrganizationRole::Recruiter->value])
            ->pluck('organizations.id');

        $courses = CourseController::withCard(Course::query())
            ->where(fn ($q) => $q->whereIn('organization_id', $managed)->orWhereHas('instructors', fn ($i) => $i->whereKey($user->id)))
            ->whereHas('organization', fn ($q) => $q->where('status', Organization::STATUS_ACTIVE))
            ->withCount(['lessons', 'sessions', 'enrollments' => fn ($q) => $q->where('status', '!=', EnrollmentStatus::Cancelled->value), 'pendingEnrollments'])
            ->orderByRaw("case status when 'published' then 0 when 'draft' then 1 else 2 end")
            ->latest('id')
            ->paginate(30);

        return CourseManageResource::collection($courses)->response();
    }

    public function store(CourseRequest $request, Organization $organization): JsonResponse
    {
        $this->authorize('create', [Course::class, $organization]);

        $course = DB::transaction(function () use ($request, $organization) {
            $course = new Course(Arr::except($request->validated(), ['skills']));
            $course->forceFill(['organization_id' => $organization->id, 'created_by' => $request->user()->id])->save();
            $this->syncSkills($course, $request->validated('skills'));

            return $course;
        });

        return ApiResponse::created($this->present($course), 'Formation enregistrée en brouillon.');
    }

    public function show(Course $course): JsonResponse
    {
        $this->authorize('teach', $course);

        return ApiResponse::success($this->present($course));
    }

    public function update(CourseRequest $request, Course $course): JsonResponse
    {
        $this->authorize('edit', $course);

        DB::transaction(function () use ($request, $course) {
            $data = Arr::except($request->validated(), ['skills']);

            if (array_key_exists('price_amount', $data) && ! $data['price_amount']) {
                $data['price_amount'] = null;
                $data['price_currency'] = null;
            }

            $course->fill($data)->save();

            if ($request->has('skills')) {
                $this->syncSkills($course, $request->validated('skills'));
            }
        });

        return ApiResponse::success($this->present($course), 'Formation mise à jour.');
    }

    public function destroy(Course $course): JsonResponse
    {
        $this->authorize('manage', $course);

        if ($course->status !== CourseStatus::Draft || $course->enrollments()->exists()) {
            throw new ApiException('Seul un brouillon sans inscrit peut être supprimé. Archivez plutôt la formation.', 'invalid_status', 422);
        }

        $course->delete();

        return ApiResponse::success(null, 'Brouillon supprimé.');
    }

    public function publish(Course $course): JsonResponse
    {
        $this->authorize('edit', $course);

        if (! in_array($course->status, [CourseStatus::Draft, CourseStatus::Archived], true)) {
            throw new ApiException('Cette formation ne peut pas être publiée dans son état actuel.', 'invalid_status', 422);
        }

        $missing = [];
        if ($course->hasOnlineContent() && ! $course->lessons()->exists()) {
            $missing[] = 'au moins une leçon';
        }
        if ($course->hasSessions() && ! $course->sessions()->where('status', SessionStatus::Scheduled->value)->where('ends_at', '>', now())->exists()) {
            $missing[] = 'au moins une séance à venir';
        }
        if ($course->certificate_type->value === 'achievement' && ! $course->lessons()->where('type', 'quiz')->exists()) {
            $missing[] = 'un quiz ou un examen final (attestation de réussite)';
        }
        if ($missing !== []) {
            throw new ApiException('Avant de publier, ajoutez '.implode(', ', $missing).'.', 'incomplete_course', 422);
        }

        $course->forceFill(['status' => CourseStatus::Published, 'published_at' => $course->published_at ?? now(), 'archived_at' => null])->save();
        $this->audit->log('course.published', $course);

        return ApiResponse::success($this->present($course), 'Formation publiée.');
    }

    /** Archivage : plus d'inscription, les inscrits gardent leur accès. */
    public function archive(Course $course): JsonResponse
    {
        $this->authorize('manage', $course);

        if ($course->status !== CourseStatus::Published) {
            throw new ApiException('Seule une formation publiée peut être archivée.', 'invalid_status', 422);
        }

        $course->forceFill(['status' => CourseStatus::Archived, 'archived_at' => now()])->save();
        $this->audit->log('course.archived', $course);

        return ApiResponse::success($this->present($course), 'Formation archivée : elle n’apparaît plus au catalogue, les inscrits gardent leur accès.');
    }

    /** Annulation : séances annulées, inscriptions annulées, règlements reçus à rembourser. */
    public function cancel(Request $request, Course $course, EnrollmentService $enrollments): JsonResponse
    {
        $this->authorize('manage', $course);
        $reason = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']], [], ['reason' => 'motif'])['reason'];

        if ($course->status === CourseStatus::Draft) {
            throw new ApiException('Un brouillon se supprime simplement.', 'invalid_status', 422);
        }

        $affected = DB::transaction(function () use ($course, $request, $reason, $enrollments) {
            $course->sessions()->where('status', SessionStatus::Scheduled->value)->where('ends_at', '>', now())
                ->update(['status' => SessionStatus::Cancelled->value, 'cancel_reason' => $reason]);

            $list = $course->enrollments()->whereIn('status', [EnrollmentStatus::Active->value, EnrollmentStatus::PendingPayment->value])
                ->whereDoesntHave('certificate')->with(['user', 'course.organization'])->get();

            foreach ($list as $enrollment) {
                $enrollments->cancel($enrollment, $request->user(), $reason, notify: false);
            }

            $course->forceFill(['status' => CourseStatus::Archived, 'archived_at' => now()])->save();
            $this->audit->log('course.cancelled', $course, reason: $reason, newValues: ['enrollments' => $list->count()]);

            return $list;
        });

        $affected->each(fn (Enrollment $enrollment) => $enrollment->user->notify(new TrainingNotification($enrollment, TrainingNotification::CANCELLED)));
        $refunds = $affected->filter(fn (Enrollment $e) => $e->payment_status === PaymentStatus::RefundDue)->count();

        return ApiResponse::success(
            $this->present($course),
            "Formation annulée. {$affected->count()} inscrit(s) prévenu(s)".($refunds ? ", {$refunds} remboursement(s) à effectuer." : '.'),
        );
    }

    /** Clôture (formation à séances) : fin de formation et attestations pour ceux qui remplissent les conditions. */
    public function finalize(Course $course, CertificateService $certificates, Request $request): JsonResponse
    {
        $this->authorize('manage', $course);

        if (! $course->hasSessions()) {
            throw new ApiException('Une formation en ligne se termine automatiquement pour chaque apprenant.', 'online_course', 422);
        }

        if ($course->sessions()->where('status', SessionStatus::Scheduled->value)->where('ends_at', '>', now())->exists()) {
            throw new ApiException('Des séances sont encore à venir : clôturez après la dernière séance.', 'sessions_pending', 422);
        }

        $result = $certificates->finalize($course, $request->user());
        $course->sessions()->where('status', SessionStatus::Scheduled->value)->where('ends_at', '<=', now())->update(['status' => SessionStatus::Completed->value]);

        return ApiResponse::success($result, "{$result['completed']} apprenant(s) ont terminé la formation, {$result['certificates']} attestation(s) délivrée(s), {$result['not_eligible']} ne remplissent pas les conditions.");
    }

    public function cover(Request $request, Course $course): JsonResponse
    {
        $this->authorize('edit', $course);
        $request->validate(['cover' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072', 'dimensions:min_width=400,min_height=200']], [], ['cover' => 'image']);

        $old = $course->cover_path;
        $file = $request->file('cover');
        $path = $file->storeAs('courses', Str::random(40).'.'.$file->extension(), 'public');
        $course->forceFill(['cover_path' => $path])->save();
        if ($old) {
            Storage::disk('public')->delete($old);
        }

        return ApiResponse::success($this->present($course), 'Image mise à jour.');
    }

    public function removeCover(Course $course): JsonResponse
    {
        $this->authorize('edit', $course);

        if ($course->cover_path) {
            Storage::disk('public')->delete($course->cover_path);
            $course->forceFill(['cover_path' => null])->save();
        }

        return ApiResponse::success($this->present($course), 'Image retirée.');
    }

    /** Formateurs : membres de l'organisation. */
    public function instructors(Request $request, Course $course): JsonResponse
    {
        $this->authorize('manage', $course);
        $data = $request->validate(['user_ids' => ['present', 'array', 'max:20'], 'user_ids.*' => ['uuid']]);

        $users = User::whereIn('public_id', $data['user_ids'])->get();
        foreach ($users as $user) {
            if ($course->organization->roleOf($user) === null) {
                throw new ApiException($user->full_name.' n’est pas membre de l’organisation.', 'not_member', 422);
            }
        }

        $course->instructors()->sync($users->pluck('id'));

        return ApiResponse::success($this->present($course), 'Formateurs mis à jour.');
    }

    /** Indicateurs d'une formation (§D.6). */
    public function stats(Course $course): JsonResponse
    {
        $this->authorize('teach', $course);

        return ApiResponse::success($this->statsFor(Course::whereKey($course->id)));
    }

    /** Tableau de bord des formations de l'organisation. */
    public function organizationStats(Request $request, Organization $organization): JsonResponse
    {
        abort_unless($organization->hasRole($request->user(), \App\Enums\OrganizationRole::Recruiter), 403);

        return ApiResponse::success([
            'courses' => [
                'published' => $organization->courses()->where('status', CourseStatus::Published->value)->count(),
                'draft' => $organization->courses()->where('status', CourseStatus::Draft->value)->count(),
                'archived' => $organization->courses()->where('status', CourseStatus::Archived->value)->count(),
            ],
            ...$this->statsFor($organization->courses()->getQuery()),
        ]);
    }

    private function statsFor($courses): array
    {
        $ids = (clone $courses)->pluck('id');
        $enrollments = Enrollment::whereIn('course_id', $ids);

        $total = (clone $enrollments)->where('status', '!=', EnrollmentStatus::Cancelled->value)->count();
        $completed = (clone $enrollments)->where('status', EnrollmentStatus::Completed->value)->count();

        // Recettes déclarées (règlements confirmés par l'organisme), par devise.
        $revenue = (clone $enrollments)->where('payment_status', PaymentStatus::Paid->value)
            ->selectRaw('currency, sum(amount) as total')->groupBy('currency')->pluck('total', 'currency')
            ->map(fn ($value) => (int) $value);

        return [
            'learners' => $total,
            'active' => (clone $enrollments)->where('status', EnrollmentStatus::Active->value)->count(),
            'pending_payments' => (clone $enrollments)->where('status', EnrollmentStatus::PendingPayment->value)->count(),
            'completed' => $completed,
            'completion_rate' => $total > 0 ? (int) round($completed * 100 / $total) : null,
            'average_score' => ($avg = (clone $enrollments)->whereNotNull('final_score')->avg('final_score')) !== null ? (int) round($avg) : null,
            'refunds_due' => (clone $enrollments)->where('payment_status', PaymentStatus::RefundDue->value)->count(),
            'certificates' => \App\Models\Certificate::whereIn('course_id', $ids)->whereNull('revoked_at')->count(),
            'revenue' => $revenue,
            'rating' => [
                'average' => ($rating = \App\Models\CourseReview::whereIn('course_id', $ids)->whereNull('hidden_at')->avg('rating')) !== null ? round((float) $rating, 1) : null,
                'count' => \App\Models\CourseReview::whereIn('course_id', $ids)->whereNull('hidden_at')->count(),
            ],
        ];
    }

    private function present(Course $course): CourseManageResource
    {
        $course = CourseController::withCard(Course::query()->withTrashed()->whereKey($course->id))
            ->with(['skills', 'instructors'])
            ->withCount(['lessons', 'sessions', 'enrollments' => fn ($q) => $q->where('status', '!=', EnrollmentStatus::Cancelled->value), 'pendingEnrollments'])
            ->firstOrFail();

        return new CourseManageResource($course);
    }

    private function syncSkills(Course $course, ?array $skills): void
    {
        if ($skills === null) {
            return;
        }

        $course->skills()->sync(collect($skills)->map(fn (string $name) => Skill::findOrCreateByName($name)->id)->unique()->values());
    }
}
