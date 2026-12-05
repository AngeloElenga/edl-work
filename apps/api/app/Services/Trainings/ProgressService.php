<?php

namespace App\Services\Trainings;

use App\Exceptions\ApiException;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\QuizAttempt;
use Illuminate\Support\Facades\DB;

/**
 * Progression de l'apprenant (§D.1–D.3, §D.7) : leçons terminées, quiz et examen final notés
 * côté serveur. Les bonnes réponses ne quittent jamais le serveur avant la correction.
 */
class ProgressService
{
    public function __construct(private readonly CertificateService $certificates) {}

    public function completeLesson(Enrollment $enrollment, Lesson $lesson): LessonProgress
    {
        $this->ensureAccess($enrollment, $lesson);

        if ($lesson->isQuiz()) {
            throw new ApiException('Un quiz se termine en le réussissant.', 'quiz_required', 422);
        }

        $progress = LessonProgress::firstOrCreate(['enrollment_id' => $enrollment->id, 'lesson_id' => $lesson->id]);
        if ($progress->completed_at === null) {
            $progress->forceFill(['completed_at' => now()])->save();
        }

        $this->refresh($enrollment);

        return $progress;
    }

    /**
     * Correction d'un quiz.
     *
     * @param  array<int|string, list<int>>  $answers  identifiant de question => indices choisis
     * @return array{score: int, passed: bool, required: int, attempts: int, attempts_left: ?int, corrections: ?list<array>}
     */
    public function submitQuiz(Enrollment $enrollment, Lesson $lesson, array $answers): array
    {
        $this->ensureAccess($enrollment, $lesson);

        if (! $lesson->isQuiz()) {
            throw new ApiException('Cette leçon n’est pas un quiz.', 'not_a_quiz', 422);
        }

        $questions = $lesson->questions;
        if ($questions->isEmpty()) {
            throw new ApiException('Ce quiz ne contient pas encore de questions.', 'empty_quiz', 422);
        }

        $result = DB::transaction(function () use ($enrollment, $lesson, $questions, $answers) {
            $progress = LessonProgress::where('enrollment_id', $enrollment->id)->where('lesson_id', $lesson->id)->lockForUpdate()->first()
                ?? LessonProgress::create(['enrollment_id' => $enrollment->id, 'lesson_id' => $lesson->id]);

            if ($lesson->max_attempts !== null && $progress->attempts >= $lesson->max_attempts) {
                throw new ApiException('Vous avez utilisé toutes vos tentatives pour ce quiz.', 'no_attempts_left', 422);
            }

            $total = 0;
            $earned = 0;
            $corrections = [];

            foreach ($questions as $question) {
                $chosen = array_map('intval', (array) ($answers[$question->id] ?? []));
                $right = $question->isAnsweredCorrectly($chosen);
                $total += $question->points;
                $earned += $right ? $question->points : 0;
                $corrections[] = [
                    'question_id' => $question->id,
                    'correct' => $right,
                    'answer' => array_values($question->correct),
                    'explanation' => $question->explanation,
                ];
            }

            $score = (int) round($total > 0 ? $earned * 100 / $total : 0);
            $required = $lesson->requiredScore($enrollment->course);
            $passed = $score >= $required;

            QuizAttempt::create([
                'enrollment_id' => $enrollment->id,
                'lesson_id' => $lesson->id,
                'answers' => $answers,
                'score' => $score,
                'passed' => $passed,
            ]);

            $progress->forceFill([
                'attempts' => $progress->attempts + 1,
                'best_score' => max($progress->best_score ?? 0, $score),
                'completed_at' => $progress->completed_at ?? ($passed ? now() : null),
            ])->save();

            if ($lesson->is_final_exam) {
                $enrollment->forceFill(['final_score' => max($enrollment->final_score ?? 0, $score)])->save();
            }

            return [
                'score' => $score,
                'passed' => $passed,
                'required' => $required,
                'attempts' => $progress->attempts,
                'attempts_left' => $lesson->max_attempts === null ? null : max(0, $lesson->max_attempts - $progress->attempts),
                // L'examen final ne dévoile pas ses réponses : il resterait réutilisable par d'autres.
                'corrections' => $lesson->is_final_exam ? null : $corrections,
            ];
        });

        $this->refresh($enrollment);

        return $result;
    }

    /** Recalcule le pourcentage et termine l'inscription si toutes les conditions sont remplies. */
    public function refresh(Enrollment $enrollment): Enrollment
    {
        $course = $enrollment->course;
        $total = $course->lessons()->count();
        $done = $total === 0 ? 0 : LessonProgress::where('enrollment_id', $enrollment->id)->whereNotNull('completed_at')
            ->whereIn('lesson_id', $course->lessons()->select('id'))->count();

        $enrollment->forceFill(['progress_percent' => $total === 0 ? 0 : (int) floor($done * 100 / $total)])->save();

        // Formation sans séance : la fin du contenu suffit. Avec séances, l'organisme clôture (présence).
        if (! $course->hasSessions()) {
            $this->certificates->completeIfEligible($enrollment);
        }

        return $enrollment;
    }

    private function ensureAccess(Enrollment $enrollment, Lesson $lesson): void
    {
        if ((int) $lesson->course_id !== (int) $enrollment->course_id) {
            throw new ApiException('Leçon introuvable.', 'not_found', 404);
        }

        if (! $enrollment->grantsAccess()) {
            throw new ApiException(
                $enrollment->status->value === 'pending_payment'
                    ? 'Le contenu sera accessible dès que l’organisme aura confirmé votre règlement.'
                    : 'Votre inscription ne donne plus accès à ce contenu.',
                'no_access',
                403,
            );
        }
    }
}
