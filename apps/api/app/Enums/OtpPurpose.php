<?php

namespace App\Enums;

enum OtpPurpose: string
{
    case Verification = 'verification';
    case Login = 'login';
    case PasswordReset = 'password_reset';
    case ContactChange = 'contact_change';

    public function label(): string
    {
        return match ($this) {
            self::Verification => 'vérification de votre compte',
            self::Login => 'connexion',
            self::PasswordReset => 'réinitialisation du mot de passe',
            self::ContactChange => 'vérification de vos coordonnées',
        };
    }
}
