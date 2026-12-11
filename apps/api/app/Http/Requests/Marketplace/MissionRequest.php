<?php

namespace App\Http\Requests\Marketplace;

use App\Enums\Currency;
use App\Enums\MissionBudgetType;
use App\Enums\MissionWorkplace;
use App\Http\Requests\Concerns\ValidatesLocation;
use App\Models\Mission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class MissionRequest extends FormRequest
{
    use ValidatesLocation;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $required = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'organization_id' => ['sometimes', 'nullable', 'uuid'],
            'category_id' => ['sometimes', 'nullable', 'integer', Rule::exists('service_categories', 'id')->where('is_active', true)],
            'title' => [$required, 'string', 'min:5', 'max:150'],
            'description' => [$required, 'string', 'min:20', 'max:10000'],
            'deliverables' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'skills' => ['sometimes', 'array', 'max:15'],
            'skills.*' => ['string', 'min:2', 'max:100'],

            'budget_type' => [$required, Rule::enum(MissionBudgetType::class)],
            'budget_min' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:100000000'],
            'budget_max' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:100000000'],
            'currency' => [$required, Rule::enum(Currency::class)],

            'workplace' => [$required, Rule::enum(MissionWorkplace::class)],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'latitude' => ['sometimes', 'nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['sometimes', 'nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            ...$this->locationRules(),

            'starts_on' => ['sometimes', 'nullable', 'date'],
            'deadline_on' => ['sometimes', 'nullable', 'date'],
            'duration_days' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:730'],
            'is_urgent' => ['sometimes', 'boolean'],
            'visibility' => ['sometimes', Rule::in(Mission::VISIBILITIES)],
            'quotes_until' => ['sometimes', 'nullable', 'date'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $mission = $this->route('mission');
                $type = $this->input('budget_type', $mission?->budget_type?->value);
                $min = $this->has('budget_min') ? $this->input('budget_min') : $mission?->budget_min;
                $max = $this->has('budget_max') ? $this->input('budget_max') : $mission?->budget_max;

                if ($type !== null && $type !== 'quote' && $min === null && $max === null) {
                    $validator->errors()->add('budget_max', 'Indiquez un budget, ou choisissez « Sur devis ».');
                }

                if ($min !== null && $max !== null && (int) $min > (int) $max) {
                    $validator->errors()->add('budget_max', 'Le budget maximal doit être supérieur au minimal.');
                }

                $starts = $this->filled('starts_on') ? Carbon::parse($this->input('starts_on')) : $mission?->starts_on;
                $deadline = $this->filled('deadline_on') ? Carbon::parse($this->input('deadline_on')) : $mission?->deadline_on;
                $quotes = $this->filled('quotes_until') ? Carbon::parse($this->input('quotes_until')) : $mission?->quotes_until;

                if ($this->filled('starts_on') && $starts->lt(today())) {
                    $validator->errors()->add('starts_on', 'La date de début doit être aujourd’hui ou plus tard.');
                }

                if ($starts && $deadline && $deadline->lt($starts)) {
                    $validator->errors()->add('deadline_on', 'La date de fin doit suivre la date de début.');
                }

                if ($this->filled('quotes_until') && $quotes->lt(today())) {
                    $validator->errors()->add('quotes_until', 'La date limite des devis doit être aujourd’hui ou plus tard.');
                }

                if ($quotes && $deadline && $quotes->gt($deadline)) {
                    $validator->errors()->add('quotes_until', 'La date limite des devis doit précéder la fin de la mission.');
                }

                $this->checkLocation($validator, $mission);
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'titre', 'description' => 'description', 'category_id' => 'catégorie', 'budget_type' => 'type de budget',
            'budget_min' => 'budget minimal', 'budget_max' => 'budget maximal', 'currency' => 'devise', 'workplace' => 'lieu de réalisation',
            'starts_on' => 'date de début', 'deadline_on' => 'date de fin', 'quotes_until' => 'date limite des devis', 'address' => 'adresse',
        ];
    }
}
