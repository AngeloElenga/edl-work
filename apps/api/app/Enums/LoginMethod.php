<?php

namespace App\Enums;

enum LoginMethod: string
{
    case Password = 'password';
    case Otp = 'otp';
    case Verification = 'verification';
    case PasswordReset = 'password_reset';
}
