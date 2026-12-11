<?php

namespace App\Http\Requests\Marketplace;

use App\Enums\Currency;
use App\Enums\ProviderAvailability;
use App\Enums\RateUnit;
use App\Http\Requests\Concerns\ValidatesLocation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ProviderProfileRequest extends FormRequest
{
    use ValidatesLocation;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $exists = $this->user()->providerProfile !== null;

        return [
            'headline' => [$exists ? 'sometimes' : 'required', 'string', 'min:5', 'max:150'],
            'bio' => ['sometimes', 'nullable', 'string', 'max:3000'],
            'years_experience' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:60'],
            'rate_amount' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:100000000'],
            'rate_currency' => ['sometimes', 'nullable', 'required_with:rate_amount', Rule::enum(Currency::class)],
            'rate_unit' => ['sometimes', 'nullable', 'required_with:rate_amount', Rule::enum(RateUnit::class)],
            'availability' => ['sometimes', Rule::enum(ProviderAvailability::class)],
            'works_remotely' => ['sometimes', 'boolean'],
            'travel_radius_km' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:1000'],
            'is_listed' => ['sometimes', 'boolean'],
            'category_ids' => [$exists ? 'sometimes' : 'required', 'array', 'min:1', 'max:5'],
            'category_ids.*' => ['integer', Rule::exists('service_categories', 'id')->where('is_active', true)],
            ...$this->locationRules(quartiers: false),
        ];
    }

    public function after(): array
    {
        return [fn (Validator $validator) => $this->checkLocation($validator, $this->user()->providerProfile)];
    }

    public function attributes(): array
    {
        return [
            'headline' => 'présentation courte', 'bio' => 'présentation', 'rate_amount' => 'tarif', 'rate_currency' => 'devise du tarif',
            'rate_unit' => 'unité du tarif', 'category_ids' => 'domaines', 'travel_radius_km' => 'rayon de déplacement',
        ];
    }
}
