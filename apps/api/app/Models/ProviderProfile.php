<?php

namespace App\Models;

use App\Enums\Currency;
use App\Enums\ProviderAvailability;
use App\Enums\RateUnit;
use App\Models\Concerns\HasLocation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Profil de prestataire : ce qu'il propose, où, à quel tarif indicatif, ses réalisations et sa réputation. */
class ProviderProfile extends Model
{
    use HasLocation;

    protected $fillable = [
        'headline', 'bio', 'years_experience', 'rate_amount', 'rate_currency', 'rate_unit', 'availability',
        'works_remotely', 'travel_radius_km', 'city_id', 'locality', 'commune_id', 'is_listed',
    ];

    protected $attributes = [
        'bio' => null,
        'years_experience' => null,
        'rate_amount' => null,
        'rate_currency' => null,
        'rate_unit' => null,
        'availability' => 'available',
        'works_remotely' => false,
        'travel_radius_km' => null,
        'city_id' => null,
        'locality' => null,
        'commune_id' => null,
        'is_listed' => true,
        'completed_contracts' => 0,
        'rating_avg' => null,
        'rating_count' => 0,
    ];

    protected function casts(): array
    {
        return [
            'availability' => ProviderAvailability::class,
            'rate_currency' => Currency::class,
            'rate_unit' => RateUnit::class,
            'works_remotely' => 'boolean',
            'is_listed' => 'boolean',
            'rate_amount' => 'integer',
            'years_experience' => 'integer',
            'travel_radius_km' => 'integer',
            'completed_contracts' => 'integer',
            'rating_avg' => 'float',
            'rating_count' => 'integer',
        ];
    }

    protected function locationColumns(): array
    {
        return ['locality'];
    }

    /** Annuaire : profils visibles de comptes actifs. */
    public function scopeListed(Builder $query): void
    {
        $query->where('is_listed', true)->whereHas('user', fn ($q) => $q->where('status', 'active'));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(ServiceCategory::class, 'provider_service_category')->orderBy('position')->orderBy('name');
    }

    public function portfolio(): HasMany
    {
        return $this->hasMany(PortfolioItem::class)->orderBy('position')->orderByDesc('id');
    }

    /** Recalcule la note moyenne et le nombre de contrats terminés. */
    public function refreshReputation(): void
    {
        $reviews = ServiceReview::where('subject_id', $this->user_id)->where('subject_role', 'provider')->visible();

        $this->forceFill([
            'rating_avg' => ($avg = (clone $reviews)->avg('rating')) !== null ? round((float) $avg, 2) : null,
            'rating_count' => (clone $reviews)->count(),
            'completed_contracts' => Contract::where('provider_id', $this->user_id)->where('status', 'completed')->count(),
        ])->save();
    }
}
