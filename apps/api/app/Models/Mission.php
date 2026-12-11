<?php

namespace App\Models;

use App\Enums\Currency;
use App\Enums\MissionBudgetType;
use App\Enums\MissionStatus;
use App\Enums\MissionWorkplace;
use App\Enums\OrganizationRole;
use App\Models\Concerns\HasLocation;
use App\Support\Reference;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/** Mission de sous-traitance publiée par un particulier ou une organisation (cahier §C.2). */
class Mission extends Model
{
    use HasLocation, HasUuids, SoftDeletes;

    public const VISIBILITIES = ['public', 'invited'];

    protected $fillable = [
        'category_id', 'title', 'description', 'deliverables', 'budget_type', 'budget_min', 'budget_max', 'currency',
        'workplace', 'city_id', 'locality', 'commune_id', 'quartier_id', 'quartier_name', 'address', 'latitude', 'longitude',
        'starts_on', 'deadline_on', 'duration_days', 'is_urgent', 'visibility', 'quotes_until',
    ];

    protected $hidden = ['id'];

    protected $attributes = [
        'organization_id' => null,
        'category_id' => null,
        'deliverables' => null,
        'budget_type' => 'fixed',
        'budget_min' => null,
        'budget_max' => null,
        'currency' => 'USD',
        'workplace' => 'on_site',
        'city_id' => null,
        'locality' => null,
        'commune_id' => null,
        'quartier_id' => null,
        'quartier_name' => null,
        'address' => null,
        'latitude' => null,
        'longitude' => null,
        'starts_on' => null,
        'deadline_on' => null,
        'duration_days' => null,
        'is_urgent' => false,
        'visibility' => 'public',
        'quotes_until' => null,
        'status' => 'draft',
        'published_at' => null,
        'awarded_at' => null,
        'completed_at' => null,
        'cancelled_at' => null,
        'cancel_reason' => null,
        'moderation_reason' => null,
        'review_risk' => null,
        'review_reasons' => null,
        'views_count' => 0,
    ];

    protected static function booted(): void
    {
        static::creating(function (Mission $mission): void {
            $mission->slug ??= Str::slug(Str::limit($mission->title, 120, '')).'-'.Str::lower(Str::random(6));
            $mission->reference ??= Reference::unique('MIS', self::class);
        });
    }

    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    protected function casts(): array
    {
        return [
            'status' => MissionStatus::class,
            'budget_type' => MissionBudgetType::class,
            'workplace' => MissionWorkplace::class,
            'currency' => Currency::class,
            'budget_min' => 'integer',
            'budget_max' => 'integer',
            'latitude' => 'float',
            'longitude' => 'float',
            'is_urgent' => 'boolean',
            'starts_on' => 'date',
            'deadline_on' => 'date',
            'quotes_until' => 'date',
            'duration_days' => 'integer',
            'published_at' => 'datetime',
            'awarded_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'review_reasons' => 'array',
            'views_count' => 'integer',
        ];
    }

    /** Missions visibles dans la recherche publique : ouvertes, publiques, client actif. */
    public function scopeListed(Builder $query): void
    {
        $query->where('status', MissionStatus::Open->value)
            ->where('visibility', 'public')
            ->where(fn ($q) => $q->whereNull('quotes_until')->orWhere('quotes_until', '>=', now()->toDateString()))
            ->whereHas('client', fn ($q) => $q->where('status', 'active'));
    }

    /** Reçoit encore des devis. */
    public function acceptsQuotes(): bool
    {
        return $this->status === MissionStatus::Open
            && ($this->quotes_until === null || $this->quotes_until->endOfDay()->isFuture());
    }

    /** Le client, ou l'équipe de l'organisation pour laquelle la mission est publiée (recruteur ou plus). */
    public function isManagedBy(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        if ((int) $this->client_id === (int) $user->id) {
            return true;
        }

        return $this->organization_id !== null && $this->organization?->hasRole($user, OrganizationRole::Recruiter) === true;
    }

    /** Ni le client ni un membre de son organisation ne répondent à la mission. */
    public function isOwnFor(User $user): bool
    {
        return (int) $this->client_id === (int) $user->id
            || ($this->organization_id !== null && $this->organization?->roleOf($user) !== null);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'category_id');
    }

    public function quartier(): BelongsTo
    {
        return $this->belongsTo(Quartier::class);
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class)->orderBy('name');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(MissionAttachment::class);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(MissionInvitation::class);
    }

    public function quotes(): HasMany
    {
        return $this->hasMany(Quote::class);
    }

    public function activeQuotes(): HasMany
    {
        return $this->hasMany(Quote::class)->where('status', 'submitted');
    }

    public function contract(): HasOne
    {
        return $this->hasOne(Contract::class)->whereIn('status', ['pending_signature', 'active', 'disputed', 'completed'])->latestOfMany();
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class);
    }
}
