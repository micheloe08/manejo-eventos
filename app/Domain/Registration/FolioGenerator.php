<?php

namespace App\Domain\Registration;

final class FolioGenerator
{
    // Crockford base32: sin I, L, O ni U para evitar confusiones al dictarlo.
    private const ALPHABET = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';

    public static function generate(string $prefix): string
    {
        return strtoupper($prefix).'-'.self::block().'-'.self::block();
    }

    private static function block(): string
    {
        $out = '';
        for ($i = 0; $i < 4; $i++) {
            $out .= self::ALPHABET[random_int(0, 31)];
        }

        return $out;
    }
}
