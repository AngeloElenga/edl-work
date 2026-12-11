<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/** Réalisation présentée par un prestataire (photo, lien, description). */
class PortfolioItem extends Model
{
    protected $fillable = ['title', 'description', 'url', 'completed_on', 'position'];

    protected $attributes = ['description' => null, 'image_path' => null, 'url' => null, 'completed_on' => null, 'position' => 0];

    protected function casts(): array
    {
        return ['completed_on' => 'date', 'position' => 'integer'];
    }

    public function imageUrl(): ?string
    {
        return $this->image_path ? Storage::disk('public')->url($this->image_path) : null;
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(ProviderProfile::class, 'provider_profile_id');
    }
}
