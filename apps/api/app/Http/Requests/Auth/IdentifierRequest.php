<?php

namespace App\Http\Requests\Auth;

use App\Rules\ValidIdentifier;
use App\Support\Identifier;
use Illuminate\Foundation\Http\FormRequest;

/** Requête contenant un identifiant (e-mail ou téléphone). */
class IdentifierRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'identifier' => ['required', 'string', 'max:191', new ValidIdentifier],
        ];
    }

    public function identifier(): Identifier
    {
        return Identifier::parse($this->string('identifier')->toString());
    }
}
