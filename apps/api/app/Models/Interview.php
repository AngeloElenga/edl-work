<?php

namespace App\Models;

use App\Enums\InterviewRecommendation;
use App\Enums\InterviewStatus;
use App\Enums\InterviewType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Interview extends Model
{
    use HasUuids;

    protected $fillable = [
        'type', 'duration_minutes', 'location', 'commune_id', 'latitude', 'longitude', 'video_link', 'instructions',
    ];

    protected $hidden = ['id'];

    protected $attributes = [
        'status' => 'proposed',
        'scheduled_at' => null,
        'duration_minutes' => 45,
        'location' => null,
        'commune_id' => null,
        'latitude' => null,
        'longitude' => null,
        'video_link' => null,
        'instructions' => null,
        'candidate_message' => null,
        'confirmed_at' => null,
        'cancelled_at' => null,
        'cancelled_by' => null,
        'cancel_reason' => null,
        'checked_in_at' => null,
        'checked_in_by' => null,
        'completed_at' => null,
        'report' => null,
        'rating' => null,
        'recommendation' => null,
        'reminder_24h_sent_at' => null,
        'reminder_2h_sent_at' => null,
    ];

    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    protected function casts(): array
    {
        return [
            'type' => InterviewType::class,
            'status' => InterviewStatus::class,
            'recommendation' => InterviewRecommendation::class,
            'scheduled_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'checked_in_at' => 'datetime',
            'completed_at' => 'datetime',
            'reminder_24h_sent_at' => 'datetime',
            'reminder_2h_sent_at' => 'datetime',
            'duration_minutes' => 'integer',
            'rating' => 'integer',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function commune(): BelongsTo
    {
        return $this->belongsTo(Commune::class);
    }

    public function slots(): HasMany
    {
        return $this->hasMany(InterviewSlot::class)->orderBy('starts_at');
    }
}
