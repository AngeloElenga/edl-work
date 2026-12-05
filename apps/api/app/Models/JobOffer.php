<?php

namespace App\Models;

use App\Enums\ContractType;
use App\Enums\Currency;
use App\Enums\EducationLevel;
use App\Enums\JobStatus;
use App\Enums\SalaryPeriod;
use App\Enums\WorkplaceType;
use App\Enums\WorkSchedule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Models\Concerns\HasLocation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class JobOffer extends Model
{
    use HasUuids, SoftDeletes, HasLocation;

    protected $fillable = [
        'category_id', 'title', 'description', 'missions', 'requirements', 'special_conditions',
        'contract_type', 'work_schedule', 'workplace_type', 'education_level', 'experience_min_years',
        'salary_min', 'salary_max', 'salary_currency', 'salary_period', 'salary_visible',
        'positions_count', 'questions', 'city_id', 'locality', 'commune_id', 'quartier_id', 'quartier_name', 'address', 'latitude', 'longitude',
        'application_deadline',
    ];

    protected $hidden = ['id'];

    protected $attributes = [
        'category_id' => null,
        'missions' => null,
        'requirements' => null,
        'special_conditions' => null,
        'work_schedule' => 'full_time',
        'workplace_type' => 'on_site',
        'education_level' => null,
        'experience_min_years' => null,
        'salary_min' => null,
        'salary_max' => null,
        'salary_currency' => null,
        'salary_period' => null,
        'salary_visible' => true,
        'positions_count' => 1,
        'questions' => null,
        'city_id' => null,
        'locality' => null,
        'commune_id' => null,
        'quartier_id' => null,
        'quartier_name' => null,
        'address' => null,
        'latitude' => null,
        'longitude' => null,
        'application_deadline' => null,
        'status' => 'draft',
        'published_at' => null,
        'closed_at' => null,
        'moderation_reason' => null,
        'review_risk' => null,
        'review_reasons' => null,
        'reviewed_at' => null,
        'views_count' => 0,
    ];

    protected static function booted(): void
    {
        static::creating(function (JobOffer $job): void {
            $job->slug ??= Str::slug(Str::limit($job->title, 120, '')).'-'.Str::lower(Str::random(6));
        });
    }

    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    protected function casts(): array
    {
        return [
            'contract_type' => ContractType::class,
            'work_schedule' => WorkSchedule::class,
            'workplace_type' => WorkplaceType::class,
            'review_reasons' => 'array',
            'reviewed_at' => 'datetime',
            'education_level' => EducationLevel::class,
            'salary_currency' => Currency::class,
            'salary_period' => SalaryPeriod::class,
            'salary_visible' => 'boolean',
            'salary_min' => 'integer',
            'salary_max' => 'integer',
            'experience_min_years' => 'integer',
            'positions_count' => 'integer',
            'questions' => 'array',
            'latitude' => 'float',
            'longitude' => 'float',
            'application_deadline' => 'date',
            'status' => JobStatus::class,
            'published_at' => 'datetime',
            'closed_at' => 'datetime',
            'views_count' => 'integer',
        ];
    }

    /** Offres visibles du public : publiées, date limite non dépassée, organisation active. */
    public function scopeOpen(Builder $query): void
    {
        $query->where('status', JobStatus::Published->value)
            ->where(fn ($q) => $q->whereNull('application_deadline')->orWhere('application_deadline', '>=', now()->toDateString()))
            ->whereHas('organization', fn ($q) => $q->where('status', Organization::STATUS_ACTIVE));
    }

    public function isOpen(): bool
    {
        return $this->status === JobStatus::Published
            && ($this->application_deadline === null || ! $this->application_deadline->isPast() || $this->application_deadline->isToday())
            && $this->organization?->isActive();
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(JobCategory::class, 'category_id');
    }

    public function quartier(): BelongsTo
    {
        return $this->belongsTo(Quartier::class);
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class)->withPivot('required')->orderBy('name');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }
}