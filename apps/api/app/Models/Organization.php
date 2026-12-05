<?php

namespace App\Models;

use App\Enums\OrganizationRole;
use App\Enums\OrganizationSize;
use App\Enums\OrganizationType;
use App\Enums\RegistrationType;
use App\Enums\VerificationLevel;
use App\Enums\VerificationStatus;
use App\Support\PhoneNumber;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Models\Concerns\HasLocation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Organization extends Model
{
    use HasUuids, SoftDeletes, HasLocation;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_SUSPENDED = 'suspended';

    protected $fillable = [
        'type', 'name', 'legal_name', 'legal_form', 'registration_type', 'rccm', 'id_nat', 'nif',
        'sector', 'description', 'size', 'founded_year', 'email', 'phone', 'website',
        'city_id', 'locality', 'commune_id', 'quartier_id', 'quartier_name', 'address',
    ];

    protected $hidden = ['id'];

    protected $attributes = [
        'type' => 'company',
        'legal_name' => null,
        'legal_form' => null,
        'registration_type' => 'informal',
        'rccm' => null,
        'id_nat' => null,
        'nif' => null,
        'sector' => null,
        'description' => null,
        'logo_path' => null,
        'size' => null,
        'founded_year' => null,
        'email' => null,
        'phone' => null,
        'website' => null,
        'city_id' => null,
        'locality' => null,
        'commune_id' => null,
        'quartier_id' => null,
        'quartier_name' => null,
        'address' => null,
        'latitude' => null,
        'longitude' => null,
        'status' => 'active',
        'verification_status' => 'unverified',
        'verification_level' => null,
        'verification_requested_at' => null,
        'verified_at' => null,
        'verified_by' => null,
        'verification_note' => null,
    ];

    protected static function booted(): void
    {
        static::creating(function (Organization $organization): void {
            $organization->slug ??= static::uniqueSlug($organization->name);
        });
    }

    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    protected function casts(): array
    {
        return [
            'type' => OrganizationType::class,
            'registration_type' => RegistrationType::class,
            'size' => OrganizationSize::class,
            'verification_status' => VerificationStatus::class,
            'verification_level' => VerificationLevel::class,
            'founded_year' => 'integer',
            'latitude' => 'float',
            'longitude' => 'float',
            'verification_requested_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'organisation';
        $slug = $base;

        for ($i = 2; static::withTrashed()->where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }

    protected function email(): Attribute
    {
        return Attribute::make(set: fn (?string $value) => $value === null || trim($value) === '' ? null : mb_strtolower(trim($value)));
    }

    protected function phone(): Attribute
    {
        return Attribute::make(set: fn (?string $value) => $value === null || trim($value) === '' ? null : (PhoneNumber::normalize($value) ?? $value));
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'organization_members')
            ->using(OrganizationMember::class)
            ->withPivot(['id', 'role', 'invited_by'])
            ->withTimestamps();
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(OrganizationMember::class);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(OrganizationInvitation::class);
    }

    public function jobOffers(): HasMany
    {
        return $this->hasMany(JobOffer::class);
    }

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(OrganizationDocument::class);
    }


    public function quartier(): BelongsTo
    {
        return $this->belongsTo(Quartier::class);
    }

    /** Rôle de l'utilisateur dans l'organisation, ou null s'il n'en est pas membre. */
    public function roleOf(?User $user): ?OrganizationRole
    {
        if ($user === null) {
            return null;
        }

        // value() applique déjà le cast du modèle : on reçoit l'énumération, ou une chaîne selon le contexte.
        $role = $this->memberships()->where('user_id', $user->id)->value('role');

        return match (true) {
            $role instanceof OrganizationRole => $role,
            is_string($role) => OrganizationRole::from($role),
            default => null,
        };
    }

    public function hasRole(?User $user, OrganizationRole $minimum): bool
    {
        return $this->roleOf($user)?->atLeast($minimum) ?? false;
    }

    /** Utilisateurs ayant au moins le rôle donné (ex. toute l'équipe de recrutement). */
    public function usersWithRole(OrganizationRole $minimum)
    {
        $roles = array_map(
            fn (OrganizationRole $role) => $role->value,
            array_filter(OrganizationRole::cases(), fn (OrganizationRole $role) => $role->atLeast($minimum)),
        );

        return User::whereIn('id', $this->memberships()->whereIn('role', $roles)->select('user_id'))->get();
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isVerified(): bool
    {
        return $this->verification_status === VerificationStatus::Verified;
    }

    public function logoUrl(): ?string
    {
        return $this->logo_path ? Storage::disk('public')->url($this->logo_path) : null;
    }
}
