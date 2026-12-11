<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Arrivée du prestataire sur le lieu de la mission, confirmée par le QR du client (cahier §G.3, Phase 3 GPS). */
class MissionCheckIn extends Model
{
    protected $fillable = [];

    protected $attributes = ['confirmed_by' => null, 'latitude' => null, 'longitude' => null, 'distance_m' => null];

    protected function casts(): array
    {
        return ['checked_in_at' => 'datetime', 'latitude' => 'float', 'longitude' => 'float', 'distance_m' => 'integer'];
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }
}
