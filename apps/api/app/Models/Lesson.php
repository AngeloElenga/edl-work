<?php

namespace App\Models;

use App\Enums\LessonType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lesson extends Model
{
    use HasUuids;

    protected $fillable = [
        'section_id', 'title', 'type', 'content', 'video_url', 'external_url',
        'duration_minutes', 'position', 'is_preview', 'is_final_exam', 'pass_score', 'max_attempts',
    ];

    protected $hidden = ['id'];

    protected $attributes = [
        'section_id' => null,
        'content' => null,
        'video_url' => null,
        'external_url' => null,
        'file_path' => null,
        'file_name' => null,
        'duration_minutes' => null,
        'position' => 0,
        'is_preview' => false,
        'is_final_exam' => false,
        'pass_score' => null,
        'max_attempts' => null,
    ];

    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    protected function casts(): array
    {
        return [
            'type' => LessonType::class,
            'duration_minutes' => 'integer',
            'position' => 'integer',
            'is_preview' => 'boolean',
            'is_final_exam' => 'boolean',
            'pass_score' => 'integer',
            'max_attempts' => 'integer',
        ];
    }

    public function isQuiz(): bool
    {
        return $this->type === LessonType::Quiz;
    }

    /** Note minimale du quiz : celle de la leçon, sinon celle de la formation. */
    public function requiredScore(Course $course): int
    {
        return $this->pass_score ?? $course->pass_score;
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(CourseSection::class, 'section_id');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(QuizQuestion::class)->orderBy('position')->orderBy('id');
    }
}
