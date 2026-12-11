<?php

namespace App\Models;

use App\Enums\OrganizationRole;
use App\Enums\PlatformRole;
use App\Enums\TrustLevel;
use App\Enums\UserStatus;
use App\Support\EdlId;
use App\Support\PhoneNumber;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, HasUuids, Notifiable, SoftDeletes;

    protected $guard_name = 'web';

    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'phone',
        'password',
        'locale',
    ];

    protected $hidden = [
        'id',
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'two_factor_last_step',
    ];

    /**
     * Valeurs par défaut identiques à celles de la base. Les colonnes nullables
     * sont déclarées pour qu'un utilisateur tout juste créé (inscription, tests)
     * expose les mêmes attributs qu'un utilisateur relu depuis la base.
     */
    protected $attributes = [
        'email' => null,
        'phone' => null,
        'email_verified_at' => null,
        'phone_verified_at' => null,
        'terms_accepted_at' => null,
        'last_login_at' => null,
        'suspended_at' => null,
        'two_factor_secret' => null,
        'two_factor_recovery_codes' => null,
        'two_factor_confirmed_at' => null,
        'two_factor_last_step' => null,
        'status' => 'active',
        'trust_level' => 1,
        'locale' => 'fr',
    ];

    protected static function booted(): void
    {
        static::creating(function (User $user): void {
            $user->edl_id ??= EdlId::unique();
        });

        // L'EDL-ID et l'identifiant public sont immuables.
        static::updating(function (User $user): void {
            if ($user->isDirty('edl_id') || $user->isDirty('public_id')) {
                throw new \LogicException('L’EDL-ID et l’identifiant public ne peuvent pas être modifiés.');
            }
        });
    }

    /** Seule la colonne public_id est un UUID ; la clé primaire reste un entier interne. */
    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'last_login_at' => 'datetime',
            'suspended_at' => 'datetime',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
            'two_factor_last_step' => 'integer',
            'password' => 'hashed',
            'status' => UserStatus::class,
            'trust_level' => TrustLevel::class,
        ];
    }

    protected function email(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => $value === null || trim($value) === '' ? null : mb_strtolower(trim($value)),
        );
    }

    protected function phone(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => $value === null || trim($value) === '' ? null : (PhoneNumber::normalize($value) ?? $value),
        );
    }

    protected function fullName(): Attribute
    {
        return Attribute::get(fn () => trim($this->first_name.' '.$this->last_name));
    }

    public function profile(): HasOne
    {
        return $this->hasOne(UserProfile::class);
    }

    /** Profil existant, ou créé vide au premier accès. */
    public function profileOrCreate(): UserProfile
    {
        return $this->profile()->firstOrCreate([]);
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class)->withPivot('level')->withTimestamps()->orderBy('name');
    }

    public function experiences(): HasMany
    {
        return $this->hasMany(Experience::class)->orderByDesc('is_current')->orderByDesc('start_date');
    }

    public function educations(): HasMany
    {
        return $this->hasMany(Education::class)->orderByDesc('is_current')->orderByDesc('end_date');
    }

    public function consents(): HasMany
    {
        return $this->hasMany(Consent::class);
    }

    public function organizations(): BelongsToMany
    {
        return $this->belongsToMany(Organization::class, 'organization_members')
            ->using(OrganizationMember::class)
            ->withPivot(['id', 'role'])
            ->withTimestamps();
    }

    public function resumes(): HasMany
    {
        return $this->hasMany(Resume::class)->orderByDesc('is_default')->latest('id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    public function savedCourses(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'saved_courses')->withPivot('created_at');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function savedJobs(): BelongsToMany
    {
        return $this->belongsToMany(JobOffer::class, 'saved_jobs')->withTimestamps();
    }

    /** Numéro utilisé par le canal SMS, seulement s'il est vérifié. */
    public function routeNotificationForSms(): ?string
    {
        return $this->phone_verified_at ? $this->phone : null;
    }

    /** Adresse utilisée par le canal e-mail, seulement si elle est vérifiée. */
    public function routeNotificationForMail(): ?string
    {
        return $this->email_verified_at ? $this->email : null;
    }

    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_confirmed_at !== null && $this->two_factor_secret !== null;
    }

    public function loginEvents(): HasMany
    {
        return $this->hasMany(LoginEvent::class);
    }

    public function isActive(): bool
    {
        return $this->status === UserStatus::Active;
    }

    public function isStaff(): bool
    {
        return $this->hasAnyRole(PlatformRole::values(PlatformRole::staff()));
    }

    /**
     * Compte qui recrute : profil recruteur, ou rôle de recrutement (propriétaire, administrateur, recruteur)
     * dans une organisation. Il agit pour l'organisation et ne cherche pas d'emploi avec ce compte.
     */
    public function isRecruiterAccount(): bool
    {
        if ($this->hasRole(PlatformRole::Employer->value)) {
            return true;
        }

        return OrganizationMember::where('user_id', $this->id)
            ->whereIn('role', [OrganizationRole::Owner->value, OrganizationRole::Admin->value, OrganizationRole::Recruiter->value])
            ->exists();
    }

    public function providerProfile(): HasOne
    {
        return $this->hasOne(ProviderProfile::class);
    }

    /** Propose ses services : profil Prestataire, hors équipe EDL. */
    public function provides(): bool
    {
        return ! $this->isStaff() && $this->hasRole(PlatformRole::Provider->value);
    }

    /** Recherche d'emploi : comptes personnels qui ne recrutent pas. */
    public function canSeekJobs(): bool
    {
        return ! $this->isStaff() && ! $this->isRecruiterAccount();
    }

    /** Enseigne : profil formateur, formateur d'au moins une formation, ou gestionnaire d'un organisme de formation. */
    public function teaches(): bool
    {
        if ($this->isStaff()) {
            return false;
        }

        return $this->hasRole(PlatformRole::Trainer->value)
            || \Illuminate\Support\Facades\DB::table('course_instructors')->where('user_id', $this->id)->exists()
            || OrganizationMember::where('user_id', $this->id)
                ->whereIn('role', [OrganizationRole::Owner->value, OrganizationRole::Admin->value, OrganizationRole::Recruiter->value])
                ->whereHas('organization', fn ($q) => $q->where('type', 'training_organization'))
                ->exists();
    }
}
