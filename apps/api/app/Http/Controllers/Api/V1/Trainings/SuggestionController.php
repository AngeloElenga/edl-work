<?php

namespace App\Http\Controllers\Api\V1\Trainings;

use App\Enums\EnrollmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Trainings\CourseCardResource;
use App\Http\Responses\ApiResponse;
use App\Models\Course;
use App\Models\Skill;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Formations recommandées selon les compétences manquantes (§5.4, module D) :
 * compétences demandées par les offres que la personne a sauvegardées ou auxquelles elle a postulé,
 * qu'elle n'a pas encore. Calcul déterministe et expliqué.
 */
class SuggestionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $owned = $user->skills()->pluck('skills.id');

        $jobIds = DB::table('applications')->where('user_id', $user->id)->pluck('job_offer_id')
            ->merge(DB::table('saved_jobs')->where('user_id', $user->id)->pluck('job_offer_id'))
            ->unique();

        $wanted = DB::table('job_offer_skill')->whereIn('job_offer_id', $jobIds)->whereNotIn('skill_id', $owned)
            ->select('skill_id', DB::raw('count(*) as demand'))->groupBy('skill_id')->orderByDesc('demand')->limit(20)
            ->pluck('demand', 'skill_id');

        $enrolled = $user->enrollments()->where('status', '!=', EnrollmentStatus::Cancelled->value)->pluck('course_id');

        $courses = $wanted->isEmpty() ? collect() : CourseController::withCard(Course::query()->listed())
            ->with('skills')
            ->whereNotIn('id', $enrolled)
            ->whereHas('skills', fn ($q) => $q->whereIn('skills.id', $wanted->keys()))
            ->limit(30)
            ->get()
            ->map(function (Course $course) use ($wanted) {
                $matches = $course->skills->whereIn('id', $wanted->keys());
                $course->setAttribute('match_score', $matches->sum(fn (Skill $skill) => $wanted[$skill->id]));
                $course->setAttribute('match_skills', $matches->pluck('name')->values()->all());

                return $course;
            })
            ->sortByDesc('match_score')
            ->take(6)
            ->values();

        return ApiResponse::success($courses->map(fn (Course $course) => [
            ...(new CourseCardResource($course))->resolve($request),
            'reason' => 'Compétences demandées par vos offres : '.implode(', ', $course->match_skills).'.',
            'skills' => $course->match_skills,
        ])->values());
    }
}
