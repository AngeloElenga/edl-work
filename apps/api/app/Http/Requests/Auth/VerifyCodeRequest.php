<?php

namespace App\Http\Requests\Auth;

class VerifyCodeRequest extends IdentifierRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'code' => ['required', 'string', 'regex:/^\d{6}$/'],
            'device_name' => ['required', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.regex' => 'Le code doit contenir 6 chiffres.',
            'device_name.required' => 'Le nom de l’appareil est obligatoire.',
        ];
    }
}
