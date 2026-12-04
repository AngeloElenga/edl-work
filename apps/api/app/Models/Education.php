<?php

namespace App\Models;

use App\Enums\EducationLevel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Education extends Model
{
    protected $table = 'educations';

    protected $fillable = [
        'institution', 'diploma', 'level', 'field_of_study',
        'start_date', 'end_date', 'is_current', 'description',
    ];

    protected $attributes = [
        'level' => null,
        'field_of_study' => null,
        'start_date' => null,
        'end_date' => null,
        'is_current' => false,
        'description' => null,
        'verified_at' => null,
    ];

    protected function casts(): array
    {
        return [
            'level' => EducationLevel::class,
            'start_date' => 'date',
            'end_date' => 'date',
            'is_current' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (Education $education): void {
            if ($education->verified_at !== null && $education->isDirty(['institution', 'diploma', 'level', 'end_date'])) {
                $education->verified_at = null;
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
