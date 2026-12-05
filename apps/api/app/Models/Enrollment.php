<?php

namespace App\Models;

use App\Enums\Currency;
use App\Enums\EnrollmentStatus;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Enrollment extends Model
{
    use HasUuids;

    protected $fillable = [];

    protected $hidden = ['id'];

    protected $attributes = [
        'amount' => null,
        'currency' => null,
        'payment_reference' => null,
        'payment_confirmed_by' => null,
        'payment_confirmed_at' => null,
        'progress_percent' => 0,
        'final_score' => null,
        'assigned_by' => null,
        'due_at' => null,
        'completed_at' => null,
        'cancelled_at' => null,
        'cancel_reason' => null,
    ];

    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    protected function casts(): array
    {
        return [
            'status' => EnrollmentStatus::class,
            'payment_status' => PaymentStatus::class,
            'currency' => Currency::class,
            'amount' => 'integer',
            'progress_percent' => 'integer',
            'final_score' => 'integer',
            'payment_confirmed_at' => 'datetime',
            'due_at' => 'date',
            'enrolled_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /** Accès au contenu et aux séances : inscription en cours ou terminée. */
    public function grantsAccess(): bool
    {
        return in_array($this->status, [EnrollmentStatus::Active, EnrollmentStatus::Completed], true);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function progress(): HasMany
    {
        return $this->hasMany(LessonProgress::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(SessionAttendance::class);
    }

    public function certificate(): HasOne
    {
        return $this->hasOne(Certificate::class);
    }
}
