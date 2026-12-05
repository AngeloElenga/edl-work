<?php

namespace App\Http\Controllers\Api\V1\Trainings;

use App\Enums\CourseFormat;
use App\Enums\CourseLevel;
use App\Enums\EnrollmentStatus;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Resources\Trainings\CourseCardResource;
use App\Http\Resources\Trainings\CourseResource;
use App\Http\Resources\Trainings\LessonResource;
use App\Http\Responses\ApiResponse;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\CourseReview;
use App\Models\Enrollment;
use App\Models\Lesson;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Catalogue public des formations (§D.1) et fiche d'une formation. */
class CourseController extends Controller
{
    /**
     * Relations et agrégats d'une carte de formation (requête ou relation).
     *
     * @template T of Builder|\Illuminate\Database\Eloquent\Relations\Relation
     *
     * @param  T  $query
     * @return T
     */
    public static function withCard($query)
    {
        return $query->with(['organization', 'category', 'nextSessions.city'])
            ->withAvg(['reviews' => fn ($q) => $q->whereNull('hidden_at')], 'rating')
            ->withCount(['reviews' => fn ($q) => $q->whereNull('hidden_at')]);
    }

    public function categories(): JsonResponse
    {
        return ApiResponse::success(CourseCategory::orderBy('name')->get(['id', 'name', 'slug']));
    }

    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer'],
            'format' => ['nullable', Rule::enum(CourseFormat::class)],
            'level' => ['nullable', Rule::enum(CourseLevel::class)],
            'price' => ['nullable', Rule::in(['free', 'paid'])],
            'city_id' => ['nullable', 'integer'],
            'certificate' => ['nullable', 'boolean'],
            'organization' => ['nullable', 'string', 'max:190'],
            'sort' => ['nullable', Rule::in(['recent', 'rating', 'upcoming'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $query = self::withCard(Course::query()->listed())
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.str_replace(['%', '_'], ['\%', '\_'], $request->string('q')).'%';
                $q->where(fn ($w) => $w->where('title', 'like', $term)->orWhere('summary', 'like', $term)
                    ->orWhereHas('skills', fn ($s) => $s->where('name', 'like', $term)));
            })
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->integer('category_id')))
            ->when($request->filled('format'), fn ($q) => $q->where('format', $request->string('format')))
            ->when($request->filled('level'), fn ($q) => $q->where('level', $request->string('level')))
            ->when($request->input('price') === 'free', fn ($q) => $q->where(fn ($w) => $w->whereNull('price_amount')->orWhere('price_amount', 0)))
            ->when($request->input('price') === 'paid', fn ($q) => $q->where('price_amount', '>', 0))
            ->when($request->boolean('certificate'), fn ($q) => $q->where('certificate_type', '!=', 'none'))
            // Une ville : les formations en ligne restent proposées, elles se suivent de partout.
            ->when($request->filled('city_id'), fn ($q) => $q->where(fn ($w) => $w
                ->where('format', CourseFormat::Online->value)
                ->orWhereHas('nextSessions', fn ($s) => $s->where(fn ($m) => $m->where('city_id', $request->integer('city_id'))->orWhere('mode', 'online')))))
            ->when($request->filled('organization'), fn ($q) => $q->whereHas('organization', fn ($o) => $o->where('slug', $request->string('organization'))));

        match ($request->input('sort', 'recent')) {
            'rating' => $query->orderByDesc('reviews_avg_rating')->orderByDesc('published_at'),
            'upcoming' => $query->withMin('nextSessions', 'starts_at')->orderByRaw('next_sessions_min_starts_at is null')->orderBy('next_sessions_min_starts_at'),
            default => $query->orderByDesc('published_at'),
        };

        $courses = $query->paginate($request->integer('per_page', 18));
        $this->markSaved($request, $courses->getCollection());

        return CourseCardResource::collection($courses)->response();
    }

    public function show(Request $request, string $slug): JsonResponse
    {
        $course = self::withCard(Course::query()->where('slug', $slug))
            ->with(['skills', 'instructors.profile', 'sections', 'lessons', 'sessions' => fn ($q) => $q->with(['city', 'commune', 'quartier'])])
            ->first();

        $user = $request->user('sanctum');

        if ($course === null || ! Gate::forUser($user)->allows('view', $course)) {
            throw new ApiException('Formation introuvable.', 'not_found', 404);
        }

        $resource = new CourseResource($course);
        $resource->seatsLeft = $course->seatsLeft();

        if ($user !== null) {
            $resource->myEnrollment = Enrollment::where('course_id', $course->id)->where('user_id', $user->id)->first();
            $course->setAttribute('saved', $user->savedCourses()->whereKey($course->id)->exists());
        }

        return ApiResponse::success($resource);
    }

    /** Leçon en accès libre (aperçu) : visible sans inscription. */
    public function preview(Request $request, string $slug, string $lessonId): JsonResponse
    {
        $course = Course::where('slug', $slug)->first();
        $lesson = $course?->lessons()->where('public_id', $lessonId)->with('questions')->first();

        if ($course === null || $lesson === null || ! $lesson->is_preview || ! Gate::forUser($request->user('sanctum'))->allows('view', $course)) {
            throw new ApiException('Leçon introuvable.', 'not_found', 404);
        }

        $resource = new LessonResource($lesson->setRelation('course', $course));
        $resource->fileUrl = $lesson->file_path ? "/courses/{$course->slug}/lessons/{$lesson->public_id}/file" : null;

        return ApiResponse::success($resource);
    }

    public function previewFile(Request $request, string $slug, string $lessonId)
    {
        $course = Course::where('slug', $slug)->first();
        $lesson = $course?->lessons()->where('public_id', $lessonId)->first();

        if ($course === null || $lesson === null || ! $lesson->is_preview || ! $lesson->file_path || ! Gate::forUser($request->user('sanctum'))->allows('view', $course)) {
            throw new ApiException('Document introuvable.', 'not_found', 404);
        }

        return LearningController::streamLessonFile($lesson);
    }

    /** Avis publiés (non masqués par la modération). */
    public function reviews(string $slug): JsonResponse
    {
        $course = Course::listed()->where('slug', $slug)->firstOrFail();

        $reviews = CourseReview::where('course_id', $course->id)->whereNull('hidden_at')->with('user')->latest()->paginate(20);

        return response()->json([
            'data' => collect($reviews->items())->map(fn (CourseReview $review) => [
                'id' => $review->id,
                'rating' => $review->rating,
                'comment' => $review->comment,
                'author' => $review->user->first_name.' '.mb_substr((string) $review->user->last_name, 0, 1).'.',
                'created_at' => $review->created_at?->toIso8601String(),
            ])->values(),
            'meta' => ['current_page' => $reviews->currentPage(), 'last_page' => $reviews->lastPage(), 'total' => $reviews->total()],
        ]);
    }

    public function save(Request $request, string $courseId): JsonResponse
    {
        $course = Course::listed()->where('public_id', $courseId)->firstOrFail();
        $request->user()->savedCourses()->syncWithoutDetaching([$course->id => ['created_at' => now()]]);

        return ApiResponse::success(['saved' => true], 'Formation ajoutée à vos favoris.');
    }

    public function unsave(Request $request, string $courseId): JsonResponse
    {
        $course = Course::where('public_id', $courseId)->firstOrFail();
        $request->user()->savedCourses()->detach($course->id);

        return ApiResponse::success(['saved' => false], 'Formation retirée de vos favoris.');
    }

    public function saved(Request $request): JsonResponse
    {
        $courses = self::withCard(Course::query()->select('courses.*')->listed())
            ->join('saved_courses', 'saved_courses.course_id', '=', 'courses.id')
            ->where('saved_courses.user_id', $request->user()->id)
            ->orderByDesc('saved_courses.created_at')
            ->paginate(20);
        $courses->getCollection()->each(fn (Course $course) => $course->setAttribute('saved', true));

        return CourseCardResource::collection($courses)->response();
    }

    private function markSaved(Request $request, $courses): void
    {
        $user = $request->user('sanctum');
        if ($user === null) {
            return;
        }

        $saved = $user->savedCourses()->whereIn('courses.id', $courses->pluck('id'))->pluck('courses.id')->all();
        $courses->each(fn (Course $course) => $course->setAttribute('saved', in_array($course->id, $saved, true)));
    }
}
