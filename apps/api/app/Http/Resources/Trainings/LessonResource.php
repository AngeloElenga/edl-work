<?php

namespace App\Http\Resources\Trainings;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Contenu d'une leçon pour l'apprenant. Les questions d'un quiz sont envoyées sans les bonnes réponses.
 * Attendu : questions (pour un quiz).
 *
 * @mixin \App\Models\Lesson
 */
class LessonResource extends JsonResource
{
    /** Chemin de téléchargement du document (dépend du contexte : apprenant ou aperçu). */
    public ?string $fileUrl = null;

    /** @var array{completed: bool, best_score: ?int, attempts: int}|null */
    public ?array $progress = null;

    public function toArray(Request $request): array
    {
        return [
            ...(new LessonOutlineResource($this->resource))->resolve($request),
            'content' => $this->content,
            'video_url' => $this->video_url,
            'external_url' => $this->external_url,
            'file' => $this->file_path ? ['name' => $this->file_name, 'url' => $this->fileUrl] : null,
            'pass_score' => $this->isQuiz() ? $this->requiredScore($this->course) : null,
            'max_attempts' => $this->max_attempts,
            'questions' => $this->isQuiz() ? $this->questions->map(fn ($question) => [
                'id' => $question->id,
                'prompt' => $question->prompt,
                'kind' => $question->kind,
                'options' => array_values($question->options),
                'points' => $question->points,
            ])->values() : [],
            'progress' => $this->progress,
        ];
    }
}
