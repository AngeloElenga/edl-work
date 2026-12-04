<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Application extends Model
{
    use HasUuids;

    protected $fillable = ['job_offer_id', 'user_id', 'resume_id', 'cover_letter', 'answers'];

    protected $hidden = ['id'];

    protected $attributes = [
        'resume_id' => null,
        'cover_letter' => null,
        'answers' => null,
        'status' => 'new',
        'status_changed_at' => null,
        'withdrawn_at' => null,
    ];

    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    protected function casts(): array
    {
        return [
            'answers' => 'array',
            'status' => ApplicationStatus::class,
            'status_changed_at' => 'datetime',
            'withdrawn_at' => 'datetime',
        ];
    }

    public function jobOffer(): BelongsTo
    {
        return $this->belongsTo(JobOffer::class);
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function resume(): BelongsTo
    {
        return $this->belongsTo(Resume::class);
    }

    public function interviews(): HasMany
    {
        return $this->hasMany(Interview::class)->latest('id');
    }

    public function history(): HasMany
    {
        return $this->hasMany(ApplicationStatusHistory::class)->orderBy('id');
    }
}
