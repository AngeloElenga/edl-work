<?php

namespace App\Models;

use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Report extends Model
{
    /** Éléments signalables : type public => modèle. */
    public const SUBJECTS = [
        'user' => User::class,
        'organization' => Organization::class,
        'job' => JobOffer::class,
        'course' => Course::class,
        'mission' => Mission::class,
    ];

    protected $fillable = ['reporter_id', 'subject_type', 'subject_id', 'reason', 'description'];

    protected $attributes = [
        'description' => null,
        'status' => 'open',
        'handled_by' => null,
        'resolution_note' => null,
        'handled_at' => null,
    ];

    protected function casts(): array
    {
        return [
            'reason' => ReportReason::class,
            'status' => ReportStatus::class,
            'handled_at' => 'datetime',
        ];
    }

    public function subject(): MorphTo
    {
        return $this->morphTo()->withTrashed();
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
