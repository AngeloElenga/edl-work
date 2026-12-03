<?php

namespace App\Support;

/**
 * Normalisation des numéros de téléphone au format E.164.
 * Par défaut, un numéro local est considéré comme congolais (+243).
 */
final class PhoneNumber
{
    public const DEFAULT_COUNTRY_CODE = '243';

    /**
     * Retourne le numéro au format E.164 (+243812345678) ou null s'il est invalide.
     * Accepte : 0812345678, 812345678, 243812345678, +243 81 234 56 78, 00243812345678.
     */
    public static function normalize(?string $input): ?string
    {
        if ($input === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $input);
        $hasPlus = str_starts_with(ltrim($input), '+');

        if ($digits === '') {
            return null;
        }

        if (! $hasPlus && str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
            $hasPlus = true;
        }

        if (! $hasPlus) {
            if (str_starts_with($digits, self::DEFAULT_COUNTRY_CODE) && strlen($digits) === 12) {
                // déjà avec l'indicatif, sans le +
            } elseif (str_starts_with($digits, '0') && strlen($digits) === 10) {
                $digits = self::DEFAULT_COUNTRY_CODE.substr($digits, 1);
            } elseif (strlen($digits) === 9) {
                $digits = self::DEFAULT_COUNTRY_CODE.$digits;
            } else {
                return null;
            }
        }

        $e164 = '+'.$digits;

        return self::isValidE164($e164) ? $e164 : null;
    }

    public static function isValidE164(string $value): bool
    {
        if (str_starts_with($value, '+'.self::DEFAULT_COUNTRY_CODE)) {
            // RDC : +243 suivi de 9 chiffres, mobiles commençant par 8 ou 9.
            return (bool) preg_match('/^\+243[89]\d{8}$/', $value);
        }

        return (bool) preg_match('/^\+[1-9]\d{7,14}$/', $value);
    }
}
