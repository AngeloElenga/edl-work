<?php

namespace App\Models;

use App\Enums\MilestonePaymentStatus;
use App\Enums\MilestoneStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Jalon d'un contrat : une étape livrée, vérifiée puis validée par le client (cahier §C.5–C.6). */
class ContractMilestone extends Model
{
    use HasUuids;

    protected $fillable = ['position', 'title', 'description', 'amount', 'due_on'];

    protected $hidden = ['id'];

    protected $attributes = [
        'description' => null,
        'due_on' => null,
        'status' => 'pending',
        'revision_count' => 0,
        'started_at' => null,
        'submitted_at' => null,
        'approved_at' => null,
        'reminded_at' => null,
        'payment_status' => 'unpaid',
        'payment_method' => null,
        'payment_reference' => null,
        'payment_declared_at' => null,
        'payment_confirmed_at' => null,
    ];

    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    protected function casts(): array
    {
        return [
            'status' => MilestoneStatus::class,
            'payment_status' => MilestonePaymentStatus::class,
            'amount' => 'integer',
            'position' => 'integer',
            'revision_count' => 'integer',
            'due_on' => 'date',
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
            'reminded_at' => 'datetime',
            'payment_declared_at' => 'datetime',
            'payment_confirmed_at' => 'datetime',
        ];
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function deliverables(): HasMany
    {
        return $this->hasMany(Deliverable::class, 'milestone_id')->latest('id');
    }
}
