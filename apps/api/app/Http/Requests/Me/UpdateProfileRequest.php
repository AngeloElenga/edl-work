<?php

namespace App\Http\Requests\Me;

use App\Enums\Availability;
use App\Enums\Visibility;
use App\Models\Quartier;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateProfileRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'first_name' => ['sometimes', 'string', 'max:100'],
            'last_name' => ['sometimes', 'string', 'max:100'],
            'locale' => ['sometimes', Rule::in(['fr', 'ln', 'en', 'sw'])],

            'headline' => ['sometimes', 'nullable', 'string', 'max:150'],
            'bio' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'birth_date' => ['sometimes', 'nullable', 'date', 'before:-14 years', 'after:1900-01-01'],

            'commune_id' => ['sometimes', 'nullable', 'integer', 'exists:communes,id'],
            'quartier_id' => ['sometimes', 'nullable', 'integer', 'exists:quartiers,id'],
            'quartier_name' => ['sometimes', 'nullable', 'string', 'max:150'],
            // Sans « sometimes » : si l'une est envoyée, l'autre devient obligatoire.
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],

            'availability' => ['sometimes', 'nullable', Rule::enum(Availability::class)],
            'languages' => ['sometimes', 'nullable', 'array', 'max:10'],
            'languages.*' => ['string', 'distinct', 'max:30'],
            'website' => ['sometimes', 'nullable', 'url:https,http', 'max:255'],
            'linkedin_url' => ['sometimes', 'nullable', 'url:https', 'max:255', 'regex:/^https:\/\/([a-z]{2,3}\.)?linkedin\.com\//i'],

            'visibility' => ['sometimes', 'array'],
            'visibility.*' => [Rule::enum(Visibility::class)],
        ];
    }

    public function messages(): array
    {
        return [
            'birth_date.before' => 'Vous devez avoir au moins 14 ans.',
            'linkedin_url.regex' => 'Saisissez l’adresse de votre profil LinkedIn (https://www.linkedin.com/…).',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $keys = array_keys((array) $this->input('visibility', []));
                $unknown = array_diff($keys, array_keys(Visibility::defaults()));

                if ($unknown !== []) {
                    $validator->errors()->add('visibility', 'Groupe de visibilité inconnu : '.implode(', ', $unknown).'.');
                }

                if ($this->filled('quartier_id')) {
                    $communeId = $this->input('commune_id', $this->user()->profile?->commune_id);
                    $quartier = Quartier::find($this->integer('quartier_id'));

                    if ($quartier && (int) $quartier->commune_id !== (int) $communeId) {
                        $validator->errors()->add('quartier_id', 'Ce quartier n’appartient pas à la commune choisie.');
                    }
                }
            },
        ];
    }
}
