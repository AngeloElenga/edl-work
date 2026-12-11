<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Livraison d'un jalon : message, liens et fichiers, puis décision motivée du client. */
class Deliverable extends Model
{
    protected $fillable = ['message', 'links'];

    protected $attributes = ['links' => null, 'status' => 'submitted', 'review_note' => null, 'reviewed_by' => null, 'reviewed_at' => null];

    protected function casts(): array
    {
        return ['links' => 'array', 'reviewed_at' => 'datetime'];
    }

    public function milestone(): BelongsTo
    {
        return $this->belongsTo(ContractMilestone::class, 'milestone_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function files(): HasMany
    {
        return $this->hasMany(DeliverableFile::class);
    }
}
