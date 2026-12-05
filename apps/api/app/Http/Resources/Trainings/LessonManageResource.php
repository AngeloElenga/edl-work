<?php

namespace App\Http\Resources\Trainings;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Leçon vue par l'équipe de la formation, avec les réponses des quiz. Attendu : questions. @mixin \App\Models\Lesson */
class LessonManageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            ...(new LessonOutlineResource($this->resource))->resolve($request),
            'content' => $this->content,
            'video_url' => $this->video_url,
            'external_url' => $this->external_url,
            'file' => $this->file_path ? ['name' => $this->file_name] : null,
            'pass_score' => $this->pass_score,
            'max_attempts' => $this->max_attempts,
            'questions' => $this->whenLoaded('questions', fn () => $this->questions->map(fn ($question) => [
                'id' => $question->id,
                'prompt' => $question->prompt,
                'kind' => $question->kind,
                'options' => array_values($question->options),
                'correct' => array_values($question->correct),
                'explanation' => $question->explanation,
                'points' => $question->points,
            ])->values()),
        ];
    }
}
