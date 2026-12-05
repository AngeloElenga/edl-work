<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuizQuestion extends Model
{
    public const KINDS = ['single', 'multiple'];

    protected $fillable = ['prompt', 'kind', 'options', 'correct', 'explanation', 'points', 'position'];

    protected $attributes = ['kind' => 'single', 'explanation' => null, 'points' => 1, 'position' => 0];

    protected function casts(): array
    {
        return [
            'options' => 'array',
            'correct' => 'array',
            'points' => 'integer',
            'position' => 'integer',
        ];
    }

    /** Réponse juste : exactement les bonnes options, ni plus ni moins. */
    public function isAnsweredCorrectly(array $chosen): bool
    {
        $chosen = array_values(array_unique(array_map('intval', $chosen)));
        $correct = array_values(array_unique(array_map('intval', $this->correct)));
        sort($chosen);
        sort($correct);

        return $chosen === $correct;
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }
}
