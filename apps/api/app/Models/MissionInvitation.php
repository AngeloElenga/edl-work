<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Prestataire invité par le client à proposer un devis. */
class MissionInvitation extends Model
{
    protected $fillable = ['provider_id', 'invited_by'];

    public function mission(): BelongsTo
    {
        return $this->belongsTo(Mission::class);
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'provider_id');
    }
}
