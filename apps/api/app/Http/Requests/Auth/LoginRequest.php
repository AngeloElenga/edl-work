<?php

namespace App\Http\Requests\Auth;

class LoginRequest extends IdentifierRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'password' => ['required', 'string', 'max:255'],
            'device_name' => ['required', 'string', 'max:100'],
        ];
    }
}
