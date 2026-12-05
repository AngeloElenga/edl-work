<?php

namespace App\Http\Requests\Auth;

use App\Enums\PlatformRole;
use App\Rules\ValidPhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'required_without:phone', 'string', 'email:rfc', 'max:191'],
            'phone' => ['nullable', 'required_without:email', 'string', 'max:25', new ValidPhoneNumber],
            'password' => ['nullable', 'string', Password::min(8)->letters()->numbers()],
            'profiles' => ['required', 'array', 'min:1', function (string $attribute, mixed $value, \Closure $fail) {
                // Un compte recrute ou cherche un emploi, pas les deux.
                if (is_array($value) && in_array(PlatformRole::Candidate->value, $value, true) && in_array(PlatformRole::Employer->value, $value, true)) {
                    $fail('Choisissez Candidat ou Recruteur, pas les deux.');
                }
            }],
            'profiles.*' => ['string', 'distinct', Rule::in(PlatformRole::values(PlatformRole::selfAssignable()))],
            'terms' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required_without' => 'Saisissez un numéro de téléphone ou une adresse e-mail.',
            'phone.required_without' => 'Saisissez un numéro de téléphone ou une adresse e-mail.',
            'profiles.required' => 'Choisissez au moins un profil.',
            'profiles.min' => 'Choisissez au moins un profil.',
            'profiles.*.in' => 'Ce profil n’existe pas.',
            'terms.accepted' => 'Vous devez accepter les conditions générales d’utilisation et la politique de confidentialité.',
        ];
    }
}
