<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class City extends Model
{
    public const KINDS = ['ville', 'cite'];

    protected $fillable = ['province_id', 'name', 'slug', 'kind', 'is_capital', 'latitude', 'longitude'];

    protected function casts(): array
    {
        return [
            'is_capital' => 'boolean',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function province(): BelongsTo
    {
        return $this->belongsTo(Province::class);
    }

    public function communes(): HasMany
    {
        return $this->hasMany(Commune::class)->orderBy('name');
    }
}
