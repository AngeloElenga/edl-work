<?php

namespace App\Http\Requests\Auth;

use App\Enums\OtpPurpose;
use Illuminate\Validation\Rule;

class ResendOtpRequest extends IdentifierRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'purpose' => ['required', Rule::enum(OtpPurpose::class)->only([OtpPurpose::Verification, OtpPurpose::Login, OtpPurpose::PasswordReset])],
        ];
    }

    public function purpose(): OtpPurpose
    {
        return OtpPurpose::from($this->string('purpose')->toString());
    }
}
