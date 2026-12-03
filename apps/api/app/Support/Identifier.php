<?php

namespace App\Support;

use App\Enums\OtpChannel;

/**
 * Identifiant de connexion saisi par l'utilisateur : une adresse e-mail ou un numéro de téléphone.
 */
final class Identifier
{
    private function __construct(
        public readonly string $type,
        public readonly string $value,
    ) {}

    public static function parse(?string $input): ?self
    {
        $input = trim((string) $input);

        if ($input === '') {
            return null;
        }

        if (str_contains($input, '@')) {
            $email = mb_strtolower($input);

            return filter_var($email, FILTER_VALIDATE_EMAIL) ? new self('email', $email) : null;
        }

        $phone = PhoneNumber::normalize($input);

        return $phone ? new self('phone', $phone) : null;
    }

    public static function email(string $email): self
    {
        return new self('email', mb_strtolower(trim($email)));
    }

    public static function phone(string $phone): self
    {
        return new self('phone', $phone);
    }

    public function isEmail(): bool
    {
        return $this->type === 'email';
    }

    /** Colonne de la table users correspondante. */
    public function column(): string
    {
        return $this->type;
    }

    public function verifiedColumn(): string
    {
        return $this->type.'_verified_at';
    }

    public function channel(): OtpChannel
    {
        return $this->isEmail() ? OtpChannel::Email : OtpChannel::Sms;
    }

    /** Version masquée à afficher : g***@example.com, +24381****78. */
    public function masked(): string
    {
        if ($this->isEmail()) {
            [$local, $domain] = explode('@', $this->value, 2);

            return mb_substr($local, 0, 1).'***@'.$domain;
        }

        return substr($this->value, 0, 6).str_repeat('*', max(0, strlen($this->value) - 8)).substr($this->value, -2);
    }
}
