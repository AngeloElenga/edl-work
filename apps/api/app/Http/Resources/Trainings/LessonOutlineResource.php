<?php

namespace App\Http\Resources\Trainings;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Leçon dans le programme (sans contenu). @mixin \App\Models\Lesson */
class LessonOutlineResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'section_id' => $this->section_id,
            'title' => $this->title,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'duration_minutes' => $this->duration_minutes,
            'is_preview' => $this->is_preview,
            'is_final_exam' => $this->is_final_exam,
            'position' => $this->position,
        ];
    }
}
