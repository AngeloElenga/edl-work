<?php

namespace App\Models;

use App\Enums\DisputeOutcome;
use App\Enums\DisputeReason;
use App\Enums\DisputeStatus;
use App\Support\Reference;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Litige sur un contrat, avec preuves et médiation de l'équipe EDL (cahier §C.6, §L.5). */
class Dispute extends Model
{
    use HasUuids;

    protected $fillable = ['reason', 'description', 'desired_outcome'];

    protected $hidden = ['id'];

    protected $attributes = [
        'milestone_id' => null,
        'status' => 'open',
        'outcome' => null,
        'contract_action' => null,
        'resolution' => null,
        'mediator_id' => null,
        'mediation_started_at' => null,
        'resolved_at' => null,
        'previous_contract_status' => null,
    ];

    protected static function booted(): void
    {
        static::creating(function (Dispute $dispute): void {
            $dispute->reference ??= Reference::unique('LIT', self::class);
        });
    }

    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    protected function casts(): array
    {
        return [
            'reason' => DisputeReason::class,
            'status' => DisputeStatus::class,
            'outcome' => DisputeOutcome::class,
            'mediation_started_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function isOpen(): bool
    {
        return in_array($this->status, [DisputeStatus::Open, DisputeStatus::Mediation], true);
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function milestone(): BelongsTo
    {
        return $this->belongsTo(ContractMilestone::class, 'milestone_id');
    }

    public function opener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    public function mediator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mediator_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(DisputeMessage::class)->orderBy('id');
    }
}
