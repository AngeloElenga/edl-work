<?php

namespace App\Models;

use App\Enums\PlatformRole;
use App\Enums\TrustLevel;
use App\Enums\UserStatus;
use App\Support\EdlId;
use App\Support\PhoneNumber;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
}
