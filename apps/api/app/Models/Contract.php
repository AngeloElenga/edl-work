<?php

namespace App\Models;

use App\Enums\ContractStatus;
use App\Enums\Currency;
use App\Enums\OrganizationRole;
use App\Support\Reference;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Contrat numérique entre un client et un prestataire (cahier §C.4) : parties, objet, prix, délais,
 * jalons, règlement, réception, garantie, annulation, litige. Son contenu est figé ; une empreinte
 * SHA-256 du texte accepté par les deux parties est conservée avec la date et l'adresse IP de chaque signature.
 */
class Contract extends Model
{
    use HasUuids;

    protected $fillable = [];

    protected $hidden = ['id', 'client_signed_ip', 'provider_signed_ip'];

    protected $attributes = [
        'organization_id' => null,
        'starts_on' => null,
        'due_on' => null,
        'warranty_terms' => null,
        'status' => 'pending_signature',
        'client_signed_at' => null,
        'client_signed_ip' => null,
        'client_signed_by' => null,
        'provider_signed_at' => null,
        'provider_signed_ip' => null,
        'started_at' => null,
        'completed_at' => null,
        'cancelled_at' => null,
        'cancelled_by' => null,
        'cancel_reason' => null,
    ];

    protected static function booted(): void
    {
        static::creating(function (Contract $contract): void {
            $contract->reference ??= Reference::unique('CTR', self::class);
        });
    }

    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    protected function casts(): array
    {
        return [
            'status' => ContractStatus::class,
            'currency' => Currency::class,
            'amount' => 'integer',
            'starts_on' => 'date',
            'due_on' => 'date',
            'client_signed_at' => 'datetime',
            'provider_signed_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /** Texte contractuel dont l'empreinte est signée. */
    public function termsText(): string
    {
        $milestones = $this->milestones->map(fn (ContractMilestone $m) => sprintf('%d. %s — %d %s%s', $m->position, $m->title, $m->amount, $this->currency->value, $m->due_on ? ' — échéance '.$m->due_on->format('d/m/Y') : ''))->implode("\n");

        return implode("\n\n", array_filter([
            'Contrat '.$this->reference.' — '.$this->title,
            'Objet : '.$this->scope,
            'Prix total : '.$this->amount.' '.$this->currency->value,
            $this->starts_on ? 'Début : '.$this->starts_on->format('d/m/Y') : null,
            $this->due_on ? 'Fin prévue : '.$this->due_on->format('d/m/Y') : null,
            "Jalons :\n".$milestones,
            'Règlement : '.$this->payment_terms,
            'Réception : '.$this->acceptance_terms,
            $this->warranty_terms ? 'Garantie : '.$this->warranty_terms : null,
            'Annulation : '.$this->cancellation_terms,
            'Litige : '.$this->dispute_terms,
        ]));
    }

    public function isClientSide(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        return (int) $this->client_id === (int) $user->id
            || ($this->organization_id !== null && $this->organization?->hasRole($user, OrganizationRole::Recruiter) === true);
    }

    public function isProvider(?User $user): bool
    {
        return $user !== null && (int) $this->provider_id === (int) $user->id;
    }

    public function isParty(?User $user): bool
    {
        return $this->isProvider($user) || $this->isClientSide($user);
    }

    /** Travaux possibles : contrat signé par les deux parties et sans litige en cours. */
    public function isActive(): bool
    {
        return $this->status === ContractStatus::Active;
    }

    public function mission(): BelongsTo
    {
        return $this->belongsTo(Mission::class)->withTrashed();
    }

    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'provider_id');
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function milestones(): HasMany
    {
        return $this->hasMany(ContractMilestone::class)->orderBy('position');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ContractMessage::class);
    }

    public function checkIns(): HasMany
    {
        return $this->hasMany(MissionCheckIn::class)->latest('checked_in_at');
    }

    public function disputes(): HasMany
    {
        return $this->hasMany(Dispute::class)->latest('id');
    }

    public function openDispute(): HasOne
    {
        return $this->hasOne(Dispute::class)->whereIn('status', ['open', 'mediation'])->latestOfMany();
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ServiceReview::class);
    }
}
