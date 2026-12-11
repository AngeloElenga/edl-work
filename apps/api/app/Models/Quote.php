<?php

namespace App\Models;

use App\Enums\Currency;
use App\Enums\QuoteStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Devis d'un prestataire pour une mission (cahier §C.3) : prix, délai, démarche, jalons proposés,
 * garantie et conditions. Un devis par prestataire et par mission, modifiable tant qu'il n'est pas accepté.
 */
class Quote extends Model
{
    use HasUuids;

    protected $fillable = ['amount', 'currency', 'delivery_days', 'starts_on', 'message', 'milestones', 'warranty', 'conditions', 'valid_until', 'ai_assisted'];

    protected $hidden = ['id'];

    protected $attributes = [
        'starts_on' => null,
        'warranty' => null,
        'conditions' => null,
        'valid_until' => null,
        'ai_assisted' => false,
        'status' => 'submitted',
        'shortlisted' => false,
        'decision_reason' => null,
        'decided_at' => null,
    ];

    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    protected function casts(): array
    {
        return [
            'status' => QuoteStatus::class,
            'currency' => Currency::class,
            'amount' => 'integer',
            'delivery_days' => 'integer',
            'starts_on' => 'date',
            'valid_until' => 'date',
            'milestones' => 'array',
            'ai_assisted' => 'boolean',
            'shortlisted' => 'boolean',
            'decided_at' => 'datetime',
        ];
    }

    public function isOpen(): bool
    {
        return $this->status === QuoteStatus::Submitted;
    }

    public function isExpired(): bool
    {
        return $this->valid_until !== null && $this->valid_until->endOfDay()->isPast();
    }

    public function mission(): BelongsTo
    {
        return $this->belongsTo(Mission::class);
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'provider_id');
    }

    public function contract(): HasOne
    {
        return $this->hasOne(Contract::class);
    }
}
