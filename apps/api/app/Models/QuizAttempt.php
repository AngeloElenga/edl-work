<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuizAttempt extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['enrollment_id', 'lesson_id', 'answers', 'score', 'passed'];

    protected function casts(): array
    {
        return ['answers' => 'array', 'score' => 'integer', 'passed' => 'boolean'];
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }
}
