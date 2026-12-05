<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LessonProgress extends Model
{
    protected $table = 'lesson_progress';

    protected $fillable = ['enrollment_id', 'lesson_id'];

    protected $attributes = ['completed_at' => null, 'best_score' => null, 'attempts' => 0];

    protected function casts(): array
    {
        return ['completed_at' => 'datetime', 'best_score' => 'integer', 'attempts' => 'integer'];
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }
}
