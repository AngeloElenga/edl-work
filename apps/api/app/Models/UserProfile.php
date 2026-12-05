<?php

namespace App\Models;

use App\Enums\Availability;
use App\Enums\Visibility;
use App\Models\Concerns\HasLocation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class UserProfile extends Model
{
    use HasLocation;

    protected $fillable = [
        'headline', 'bio', 'birth_date', 'city_id', 'locality', 'commune_id', 'quartier_id', 'quartier_name',
        'availability', 'languages', 'website', 'linkedin_url', 'visibility',
    ];

    protected $attributes = [
        'headline' => null,
        'bio' => null,
        'avatar_path' => null,
        'birth_date' => null,
        'city_id' => null,
        'locality' => null,
        'commune_id' => null,
        'quartier_id' => null,
        'quartier_name' => null,
        'latitude' => null,
        'longitude' => null,
        'location_updated_at' => null,
        'availability' => null,
        'languages' => null,
        'website' => null,
        'linkedin_url' => null,
        'visibility' => null,
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'latitude' => 'float',
            'longitude' => 'float',
            'location_updated_at' => 'datetime',
            'availability' => Availability::class,
            'languages' => 'array',
            'visibility' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }


    public function quartier(): BelongsTo
    {
        return $this->belongsTo(Quartier::class);
    }

    /** Visibilité effective de chaque groupe, valeurs par défaut comprises. */
    public function visibilityFor(string $group): Visibility
    {
        $value = ($this->visibility ?? [])[$group] ?? Visibility::defaults()[$group] ?? Visibility::Private->value;

        return Visibility::tryFrom($value) ?? Visibility::Private;
    }

    public function fullVisibility(): array
    {
        return array_merge(Visibility::defaults(), $this->visibility ?? []);
    }

    public function avatarUrl(): ?string
    {
        return $this->avatar_path ? Storage::disk('public')->url($this->avatar_path) : null;
    }

    public function quartierLabel(): ?string
    {
        return $this->quartier?->name ?? $this->quartier_name;
    }
}
