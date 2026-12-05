<?php

namespace App\Models;

use App\Enums\CertificateType;
use App\Enums\CourseFormat;
use App\Enums\CourseLevel;
use App\Enums\CourseStatus;
use App\Enums\CourseVisibility;
use App\Enums\Currency;
use App\Enums\EnrollmentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Course extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = [
        'category_id', 'title', 'summary', 'description', 'objectives', 'prerequisites', 'audience',
        'level', 'language', 'format', 'visibility', 'duration_hours', 'capacity', 'enrollment_deadline',
        'price_amount', 'price_currency', 'certificate_type', 'pass_score', 'attendance_threshold',
    ];

    protected $hidden = ['id'];

    protected $attributes = [
        'category_id' => null,
        'objectives' => null,
        'prerequisites' => null,
        'audience' => null,
        'level' => 'all',
        'language' => 'fr',
        'visibility' => 'public',
        'duration_hours' => null,
        'capacity' => null,
        'enrollment_deadline' => null,
        'price_amount' => null,
        'price_currency' => null,
        'certificate_type' => 'none',
        'pass_score' => 70,
        'attendance_threshold' => 80,
        'cover_path' => null,
        'status' => 'draft',
        'published_at' => null,
        'archived_at' => null,
        'moderation_reason' => null,
    ];

    protected static function booted(): void
    {
        static::creating(function (Course $course): void {
            $course->slug ??= Str::slug(Str::limit($course->title, 120, '')).'-'.Str::lower(Str::random(6));
        });
    }

    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    protected function casts(): array
    {
        return [
            'level' => CourseLevel::class,
            'format' => CourseFormat::class,
            'visibility' => CourseVisibility::class,
            'status' => CourseStatus::class,
            'certificate_type' => CertificateType::class,
            'price_currency' => Currency::class,
            'price_amount' => 'integer',
            'duration_hours' => 'integer',
            'capacity' => 'integer',
            'pass_score' => 'integer',
            'attendance_threshold' => 'integer',
            'enrollment_deadline' => 'date',
            'published_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }

    /** Catalogue public : publiée, ouverte à tous, organisation active. */
    public function scopeListed(Builder $query): void
    {
        $query->where('status', CourseStatus::Published->value)
            ->where('visibility', CourseVisibility::Public->value)
            ->whereHas('organization', fn ($q) => $q->where('status', Organization::STATUS_ACTIVE));
    }

    public function coverUrl(): ?string
    {
        return $this->cover_path ? Storage::disk('public')->url($this->cover_path) : null;
    }

    public function isFree(): bool
    {
        return ! $this->price_amount;
    }

    public function isPublished(): bool
    {
        return $this->status === CourseStatus::Published;
    }

    public function hasOnlineContent(): bool
    {
        return $this->format !== \App\Enums\CourseFormat::InPerson;
    }

    public function hasSessions(): bool
    {
        return $this->format !== \App\Enums\CourseFormat::Online;
    }

    /** Places restantes (null = illimité). Compte les inscriptions non annulées. */
    public function seatsLeft(): ?int
    {
        if ($this->capacity === null) {
            return null;
        }

        $taken = $this->enrollments()->where('status', '!=', EnrollmentStatus::Cancelled->value)->count();

        return max(0, $this->capacity - $taken);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(CourseCategory::class, 'category_id');
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class)->orderBy('name');
    }

    public function instructors(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'course_instructors')->withTimestamps();
    }

    public function sections(): HasMany
    {
        return $this->hasMany(CourseSection::class)->orderBy('position')->orderBy('id');
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class)->orderBy('position')->orderBy('id');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(CourseSession::class)->orderBy('starts_at');
    }

    /** Séances à venir (programmées, pas encore terminées). */
    public function nextSessions(): HasMany
    {
        return $this->hasMany(CourseSession::class)->where('status', 'scheduled')->where('ends_at', '>', now())->orderBy('starts_at');
    }

    public function pendingEnrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class)->where('payment_status', 'pending')->where('status', 'pending_payment');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(CourseReview::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }
}
