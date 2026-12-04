<?php

namespace App\Http\Requests;

use App\Enums\ContractType;
use App\Enums\Currency;
use App\Enums\EducationLevel;
use App\Enums\SalaryPeriod;
use App\Enums\WorkplaceType;
use App\Enums\WorkSchedule;
use App\Models\Quartier;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Champs d'une offre (cahier §B.1). POST : création ; PUT : modification partielle. */
class JobOfferRequest extends FormRequest
{
    public function rules(): array
    {
        $required = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'title' => [$required, 'string', 'min:3', 'max:150'],
            'description' => [$required, 'string', 'min:30', 'max:10000'],
            'contract_type' => [$required, Rule::enum(ContractType::class)],
            'category_id' => ['sometimes', 'nullable', 'integer', 'exists:job_categories,id'],
            'missions' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'requirements' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'special_conditions' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'work_schedule' => ['sometimes', Rule::enum(WorkSchedule::class)],
            'workplace_type' => ['sometimes', Rule::enum(WorkplaceType::class)],
            'education_level' => ['sometimes', 'nullable', Rule::enum(EducationLevel::class)],
            'experience_min_years' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:40'],

            'salary_min' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:1000000000'],
            'salary_max' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:1000000000', 'gte:salary_min'],
            // Sans « sometimes » : un salaire envoyé sans devise ni période est refusé.
            'salary_currency' => ['nullable', 'required_with:salary_min,salary_max', Rule::enum(Currency::class)],
            'salary_period' => ['nullable', 'required_with:salary_min,salary_max', Rule::enum(SalaryPeriod::class)],
            'salary_visible' => ['sometimes', 'boolean'],

            'positions_count' => ['sometimes', 'integer', 'min:1', 'max:1000'],
            'questions' => ['sometimes', 'nullable', 'array', 'max:10'],
            'questions.*.label' => ['required', 'string', 'max:300'],
            'questions.*.required' => ['sometimes', 'boolean'],

            'commune_id' => ['sometimes', 'nullable', 'integer', 'exists:communes,id'],
            'quartier_id' => ['sometimes', 'nullable', 'integer', 'exists:quartiers,id'],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'application_deadline' => ['sometimes', 'nullable', 'date', 'after_or_equal:today'],

            'skills' => ['sometimes', 'array', 'max:20'],
            'skills.*.name' => ['required', 'string', 'min:2', 'max:100'],
            'skills.*.required' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'application_deadline.after_or_equal' => 'La date limite ne peut pas être dans le passé.',
            'salary_currency.required_with' => 'Précisez la devise du salaire (USD ou CDF).',
            'salary_period.required_with' => 'Précisez la période du salaire (mois, jour, heure ou mission).',
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'intitulé du poste',
            'contract_type' => 'type de contrat',
            'salary_min' => 'salaire minimum',
            'salary_max' => 'salaire maximum',
            'salary_currency' => 'devise',
            'salary_period' => 'période de rémunération',
            'application_deadline' => 'date limite',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($this->filled('quartier_id')) {
                    $communeId = $this->input('commune_id', $this->route('job')?->commune_id);
                    $quartier = Quartier::find($this->integer('quartier_id'));

                    if ($quartier && (int) $quartier->commune_id !== (int) $communeId) {
                        $validator->errors()->add('quartier_id', 'Ce quartier n’appartient pas à la commune choisie.');
                    }
                }
            },
        ];
    }
}
