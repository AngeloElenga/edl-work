<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;

/**
 * Référence lisible et non séquentielle d'un document (mission, contrat, litige) : PRE-XXXX-XXXX,
 * sans caractères ambigus. La contrainte UNIQUE en base reste la garantie finale.
 */
final class Reference
{
    /** @param class-string<Model> $model */
    public static function unique(string $prefix, string $model, string $column = 'reference'): string
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $code = $prefix.'-'.self::block().'-'.self::block();
            if (! $model::query()->where($column, $code)->exists()) {
                return $code;
            }
        }

        throw new \RuntimeException('Impossible de générer une référence unique.');
    }

    private static function block(): string
    {
        $alphabet = EdlId::ALPHABET;
        $block = '';
        for ($i = 0; $i < 4; $i++) {
            $block .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return $block;
    }
}
