<?php

namespace App\Http\Requests\Concerns;

use App\Models\Commune;
use App\Models\Quartier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Validator;

/**
 * Règles communes de localisation (ville → commune → quartier, saisies libres de secours).
 * La cohérence finale (ville déduite de la commune, etc.) est assurée par le trait de modèle HasLocation.
 */
trait ValidatesLocation
{
    protected function locationRules(bool $quartiers = true, bool $locality = true, string $presence = 'sometimes'): array
    {
        $base = $presence === 'sometimes' ? ['sometimes', 'nullable'] : ['nullable'];

        return array_filter([
            'city_id' => [...$base, 'integer', 'exists:cities,id'],
            'locality' => $locality ? [...$base, 'string', 'max:150'] : null,
            'commune_id' => [...$base, 'integer', 'exists:communes,id'],
            'quartier_id' => $quartiers ? [...$base, 'integer', 'exists:quartiers,id'] : null,
            'quartier_name' => $quartiers ? [...$base, 'string', 'max:150'] : null,
        ]);
    }

    /** Vérifie que la commune appartient à la ville et le quartier à la commune (valeurs envoyées ou déjà enregistrées). */
    protected function checkLocation(Validator $validator, ?Model $current = null): void
    {
        if ($validator->errors()->hasAny(['city_id', 'commune_id', 'quartier_id'])) {
            return;
        }

        $communeId = $this->has('commune_id') ? $this->input('commune_id') : $current?->commune_id;

        if ($communeId && $this->filled('city_id')) {
            $communeCity = Commune::whereKey($communeId)->value('city_id');
            // Une commune ancienne et une nouvelle ville : le modèle effacera la commune, pas d'erreur.
            if ($this->has('commune_id') && (int) $communeCity !== $this->integer('city_id')) {
                $validator->errors()->add('commune_id', 'Cette commune n’appartient pas à la ville choisie.');
            }
        }

        if ($this->filled('quartier_id')) {
            $quartierCommune = Quartier::whereKey($this->integer('quartier_id'))->value('commune_id');
            if ((int) $quartierCommune !== (int) $communeId) {
                $validator->errors()->add('quartier_id', 'Ce quartier n’appartient pas à la commune choisie.');
            }
        }
    }
}
