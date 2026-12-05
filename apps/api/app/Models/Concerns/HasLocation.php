<?php

namespace App\Models\Concerns;

use App\Models\City;
use App\Models\Commune;
use App\Models\Quartier;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Localisation hiérarchique (ville → commune → quartier) avec saisies libres
 * de secours (« locality » pour une localité hors référentiel, « quartier_name »
 * pour un quartier non listé).
 *
 * Garantit la cohérence à l'enregistrement, quel que soit le point d'entrée :
 * la ville se déduit de la commune, un changement de ville efface la commune
 * et le quartier devenus incohérents, une ville du référentiel efface la localité libre.
 */
trait HasLocation
{
    public static function bootHasLocation(): void
    {
        static::saving(function ($model) {
            $columns = $model->locationColumns();
            $watched = array_intersect(['city_id', 'commune_id', 'quartier_id', 'locality'], ['city_id', 'commune_id', ...$columns]);

            if ($model->exists && ! $model->isDirty($watched)) {
                return;
            }

            if ($model->commune_id !== null) {
                $communeCity = Commune::whereKey($model->commune_id)->value('city_id');

                if ($model->city_id === null || ! $model->isDirty('city_id')) {
                    $model->city_id = $communeCity;
                } elseif ((int) $model->city_id !== (int) $communeCity) {
                    // La ville a changé sans nouvelle commune : l'ancienne commune ne vaut plus.
                    $model->commune_id = null;
                }
            }

            if ($model->commune_id === null) {
                if (in_array('quartier_id', $columns, true)) {
                    $model->quartier_id = null;
                }
                if (in_array('quartier_name', $columns, true) && $model->isDirty('commune_id')) {
                    $model->quartier_name = null;
                }
            } elseif (in_array('quartier_id', $columns, true) && $model->quartier_id !== null) {
                $quartierCommune = Quartier::whereKey($model->quartier_id)->value('commune_id');
                if ((int) $quartierCommune !== (int) $model->commune_id) {
                    $model->quartier_id = null;
                }
            }

            if (in_array('quartier_name', $columns, true) && in_array('quartier_id', $columns, true) && $model->quartier_id !== null) {
                $model->quartier_name = null;
            }

            if (in_array('locality', $columns, true) && $model->city_id !== null) {
                $model->locality = null;
            }
        });
    }

    /** Colonnes de localisation présentes sur ce modèle, en plus de city_id et commune_id. */
    protected function locationColumns(): array
    {
        return ['quartier_id', 'quartier_name', 'locality'];
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function commune(): BelongsTo
    {
        return $this->belongsTo(Commune::class);
    }

    /** Libellé lisible : « Quartier, Commune, Ville » ou la localité libre. */
    public function locationLabel(): ?string
    {
        $parts = array_filter([
            $this->relationLoaded('commune') ? $this->commune?->name : null,
            $this->relationLoaded('city') ? $this->city?->name : null,
        ]);

        if ($parts === [] && ($this->locality ?? null)) {
            return $this->locality;
        }

        return $parts === [] ? null : implode(', ', $parts);
    }
}
