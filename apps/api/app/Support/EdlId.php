<?php

namespace App\Support;

use App\Models\User;

/**
 * Génère l'EDL-ID : identifiant public, unique, non séquentiel et immuable.
 * Format : EDL-XXXX-XXXX, sans caractères ambigus (0/O, 1/I/L, U).
 */
final class EdlId
{
    public const ALPHABET = '23456789ABCDEFGHJKMNPQRSTVWXYZ';

    public const PATTERN = '/^EDL-[23456789ABCDEFGHJKMNPQRSTVWXYZ]{4}-[23456789ABCDEFGHJKMNPQRSTVWXYZ]{4}$/';

    public static function generate(): string
    {
        return 'EDL-'.self::block().'-'.self::block();
    }

    /** Génère un EDL-ID absent de la base. La contrainte UNIQUE reste la garantie finale. */
    public static function unique(): string
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $id = self::generate();

            if (! User::withTrashed()->where('edl_id', $id)->exists()) {
                return $id;
            }
        }

        throw new \RuntimeException('Impossible de générer un EDL-ID unique.');
    }

    public static function isValid(string $value): bool
    {
        return (bool) preg_match(self::PATTERN, $value);
    }

    private static function block(): string
    {
        $max = strlen(self::ALPHABET) - 1;
        $block = '';

        for ($i = 0; $i < 4; $i++) {
            $block .= self::ALPHABET[random_int(0, $max)];
        }

        return $block;
    }
}
