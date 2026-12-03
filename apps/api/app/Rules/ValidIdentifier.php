<?php

namespace App\Rules;

use App\Support\Identifier;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidIdentifier implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || Identifier::parse($value) === null) {
            $fail('Saisissez une adresse e-mail ou un numéro de téléphone valide.');
        }
    }
}
