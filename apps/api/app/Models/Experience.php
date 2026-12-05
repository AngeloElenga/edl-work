<?php

namespace App\Models;

use App\Enums\EmploymentType;
use App\Models\Concerns\HasLocation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Experience extends Model
{
    use HasLocation;

    protected $fillable = [
        'position', 'company_name', 'city_id', 'commune_id', 'location', 'employment_type',
        'description', 'start_date', 'end_date', 'is_current',
    ];

    protected $attributes = [
        'city_id' => null,
        'commune_id' => null,
        'location' => null,
        'employment_type' => null,
        'description' => null,
        'end_date' => null,
        'is_current' => false,
        'verified_at' => null,
    ];

    protected function casts(): array
    {
        return [
            'employment_type' => EmploymentType::class,
            'start_date' => 'date',
            'end_date' => 'date',
            'is_current' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Une expérience vérifiée qui change de contenu doit être vérifiée à nouveau.
        static::updating(function (Experience $experience): void {
            if ($experience->verified_at !== null && $experience->isDirty(['position', 'company_name', 'start_date', 'end_date', 'is_current'])) {
                $experience->verified_at = null;
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected function locationColumns(): array
    {
        return [];
    }
}
