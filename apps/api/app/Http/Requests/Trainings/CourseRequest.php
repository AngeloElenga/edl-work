<?php

namespace App\Http\Requests\Trainings;

use App\Enums\CertificateType;
use App\Enums\CourseFormat;
use App\Enums\CourseLevel;
use App\Enums\CourseVisibility;
use App\Enums\Currency;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Création (champs obligatoires) ou modification (champs envoyés seulement) d'une formation. */
class CourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $required = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'title' => [$required, 'string', 'min:5', 'max:150'],
            'summary' => [$required, 'string', 'min:20', 'max:300'],
            'description' => [$required, 'string', 'min:50', 'max:20000'],
            'objectives' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'prerequisites' => ['sometimes', 'nullable', 'string', 'max:3000'],
            'audience' => ['sometimes', 'nullable', 'string', 'max:3000'],
            'category_id' => ['sometimes', 'nullable', 'integer', 'exists:course_categories,id'],
            'level' => ['sometimes', Rule::enum(CourseLevel::class)],
            'language' => ['sometimes', Rule::in(['fr', 'ln', 'sw', 'en'])],
            'format' => [$required, Rule::enum(CourseFormat::class)],
            'visibility' => ['sometimes', Rule::enum(CourseVisibility::class)],
            'duration_hours' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:2000'],
            'capacity' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:10000'],
            'enrollment_deadline' => ['sometimes', 'nullable', 'date'],
            'price_amount' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:100000000'],
            'price_currency' => ['sometimes', 'nullable', Rule::enum(Currency::class), 'required_with:price_amount'],
            'certificate_type' => ['sometimes', Rule::enum(CertificateType::class)],
            'pass_score' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'attendance_threshold' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'skills' => ['sometimes', 'array', 'max:20'],
            'skills.*' => ['string', 'min:2', 'max:100'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $course = $this->route('course');
                $format = $this->input('format', $course?->format?->value);
                $certificate = $this->input('certificate_type', $course?->certificate_type?->value);

                // L'attestation de participation repose sur la présence aux séances.
                if ($certificate === CertificateType::Participation->value && $format === CourseFormat::Online->value) {
                    $validator->errors()->add('certificate_type', 'Une attestation de participation exige des séances : choisissez « en présentiel » ou « mixte », ou une attestation de fin de formation.');
                }

                if ($this->filled('price_amount') && (int) $this->input('price_amount') > 0 && ! $this->filled('price_currency') && $course?->price_currency === null) {
                    $validator->errors()->add('price_currency', 'Précisez la devise du prix.');
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'titre',
            'summary' => 'résumé',
            'description' => 'description',
            'format' => 'modalité',
            'price_amount' => 'prix',
            'price_currency' => 'devise',
            'capacity' => 'nombre de places',
            'enrollment_deadline' => 'date limite d’inscription',
            'pass_score' => 'note de réussite',
            'attendance_threshold' => 'présence minimale',
        ];
    }
}
