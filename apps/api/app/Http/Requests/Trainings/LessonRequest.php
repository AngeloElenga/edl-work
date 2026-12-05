<?php

namespace App\Http\Requests\Trainings;

use App\Enums\LessonType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class LessonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $required = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'title' => [$required, 'string', 'min:2', 'max:150'],
            'type' => [$required, Rule::enum(LessonType::class)],
            'section_id' => ['sometimes', 'nullable', 'integer'],
            'content' => ['sometimes', 'nullable', 'string', 'max:100000'],
            // Vidéos hébergées par un service spécialisé (YouTube, Vimeo…) : pas de stockage vidéo ici.
            'video_url' => ['sometimes', 'nullable', 'url:https', 'max:500'],
            'external_url' => ['sometimes', 'nullable', 'url:https,http', 'max:500'],
            'duration_minutes' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:1440'],
            'is_preview' => ['sometimes', 'boolean'],
            'is_final_exam' => ['sometimes', 'boolean'],
            'pass_score' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:100'],
            'max_attempts' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:20'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $lesson = $this->route('lesson');
                $type = $this->input('type', $lesson?->type?->value);

                if ($type === LessonType::Video->value && ! $this->filled('video_url') && ! $lesson?->video_url) {
                    $validator->errors()->add('video_url', 'Indiquez le lien de la vidéo.');
                }

                if ($type === LessonType::Link->value && ! $this->filled('external_url') && ! $lesson?->external_url) {
                    $validator->errors()->add('external_url', 'Indiquez le lien de la ressource.');
                }

                if ($type === LessonType::Text->value && ! $this->filled('content') && ! $lesson?->content) {
                    $validator->errors()->add('content', 'Rédigez le contenu de la leçon.');
                }

                if ($this->boolean('is_final_exam') && $type !== LessonType::Quiz->value) {
                    $validator->errors()->add('is_final_exam', 'Seul un quiz peut servir d’examen final.');
                }
            },
        ];
    }

    public function attributes(): array
    {
        return ['title' => 'titre', 'type' => 'type', 'video_url' => 'lien de la vidéo', 'external_url' => 'lien', 'duration_minutes' => 'durée'];
    }
}
