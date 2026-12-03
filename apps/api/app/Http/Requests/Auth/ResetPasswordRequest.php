<?php

namespace App\Http\Requests\Auth;

use Illuminate\Validation\Rules\Password;

class ResetPasswordRequest extends IdentifierRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'code' => ['required', 'string', 'regex:/^\d{6}$/'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
        ];
    }

    public function messages(): array
    {
        return ['code.regex' => 'Le code doit contenir 6 chiffres.'];
    }
}
