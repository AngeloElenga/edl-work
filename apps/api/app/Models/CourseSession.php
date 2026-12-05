<?php

namespace App\Models;

use App\Enums\SessionStatus;
use App\Models\Concerns\HasLocation;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Séance datée d'une formation : atelier en présentiel ou classe virtuelle (§D.4, §D.5). */
class CourseSession extends Model
{
    use HasLocation, HasUuids;

    public const MODES = ['in_person', 'online'];

    protected $fillable = [
        'title', 'starts_at', 'ends_at', 'mode', 'meeting_url',
        'city_id', 'locality', 'commune_id', 'quartier_id', 'quartier_name', 'address', 'latitude', 'longitude',
    ];

    protected $hidden = ['id'];

    protected $attributes = [
        'title' => null,
        'mode' => 'in_person',
        'meeting_url' => null,
        'city_id' => null,
        'locality' => null,
        'commune_id' => null,
        'quartier_id' => null,
        'quartier_name' => null,
        'address' => null,
        'latitude' => null,
        'longitude' => null,
        'status' => 'scheduled',
        'cancel_reason' => null,
        'reminder_sent_at' => null,
    ];

    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'status' => SessionStatus::class,
            'latitude' => 'float',
            'longitude' => 'float',
            'reminder_sent_at' => 'datetime',
        ];
    }

    public function isActive(): bool
    {
        return $this->status === SessionStatus::Scheduled;
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function quartier(): BelongsTo
    {
        return $this->belongsTo(Quartier::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(SessionAttendance::class, 'session_id');
    }
}
