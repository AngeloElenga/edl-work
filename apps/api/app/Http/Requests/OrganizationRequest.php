<?php

namespace App\Http\Requests;

use App\Enums\OrganizationSize;
use App\Enums\OrganizationType;
use App\Enums\RegistrationType;
use App\Models\Quartier;
use App\Rules\ValidPhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Création (POST) et modification (PUT) d'une organisation. */
class OrganizationRequest extends FormRequest
{
    public function rules(): array
    {
        $creating = $this->isMethod('post');
        $required = $creating ? 'required' : 'sometimes';

        return [
            'name' => [$required, 'string', 'min:2', 'max:150'],
            'type' => [$creating ? 'required' : 'prohibited', Rule::enum(OrganizationType::class)],
            'registration_type' => [$required, Rule::enum(RegistrationType::class)],
            'legal_name' => ['sometimes', 'nullable', 'string', 'max:200'],
            'legal_form' => ['sometimes', 'nullable', Rule::in(['ets', 'sarl', 'sarlu', 'sa', 'sas', 'asbl', 'cooperative', 'autre'])],
            'rccm' => ['sometimes', 'nullable', 'string', 'max:50', 'regex:/^[A-Z0-9\/\-\.\s]+$/i'],
            'id_nat' => ['sometimes', 'nullable', 'string', 'max:50', 'regex:/^[A-Z0-9\/\-\.\s]+$/i'],
            'nif' => ['sometimes', 'nullable', 'string', 'max:50', 'regex:/^[A-Z0-9\/\-\.\s]+$/i'],
            'sector' => ['sometimes', 'nullable', Rule::in(array_keys(config('edl.organizations.sectors')))],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'size' => ['sometimes', 'nullable', Rule::enum(OrganizationSize::class)],
            'founded_year' => ['sometimes', 'nullable', 'integer', 'min:1900', 'max:'.now()->year],
            'email' => ['sometimes', 'nullable', 'email:rfc', 'max:191'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:25', new ValidPhoneNumber],
            'website' => ['sometimes', 'nullable', 'url:https,http', 'max:255'],
            'commune_id' => ['sometimes', 'nullable', 'integer', 'exists:communes,id'],
            'quartier_id' => ['sometimes', 'nullable', 'integer', 'exists:quartiers,id'],
            'quartier_name' => ['sometimes', 'nullable', 'string', 'max:150'],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'type.prohibited' => 'Le type d’organisation ne peut pas être modifié.',
            'rccm.regex' => 'Le numéro RCCM contient des caractères non autorisés.',
            'id_nat.regex' => 'L’ID NAT contient des caractères non autorisés.',
            'nif.regex' => 'Le NIF contient des caractères non autorisés.',
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nom', 'registration_type' => 'statut juridique', 'sector' => 'secteur', 'size' => 'effectif'];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($this->filled('quartier_id')) {
                    $communeId = $this->input('commune_id', $this->route('organization')?->commune_id);
                    $quartier = Quartier::find($this->integer('quartier_id'));

                    if ($quartier && (int) $quartier->commune_id !== (int) $communeId) {
                        $validator->errors()->add('quartier_id', 'Ce quartier n’appartient pas à la commune choisie.');
                    }
                }
            },
        ];
    }
}
