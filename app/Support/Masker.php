<?php

namespace App\Support;

final class Masker
{
    private const DOTS = '•••';

    /** "JUAN carlos pérez" → "Juan C." */
    public static function name(string $full): string
    {
        $words = preg_split('/\s+/u', trim($full), -1, PREG_SPLIT_NO_EMPTY);

        if ($words === []) {
            return '';
        }

        $first = mb_convert_case(mb_strtolower($words[0]), MB_CASE_TITLE, 'UTF-8');

        if (count($words) === 1) {
            return $first;
        }

        return $first.' '.mb_strtoupper(mb_substr($words[1], 0, 1)).'.';
    }

    /** "Juanito@Gmail.com" → "j•••@gmail.com" */
    public static function email(?string $email): ?string
    {
        if ($email === null || ! str_contains($email, '@')) {
            return null;
        }

        [$local, $domain] = explode('@', mb_strtolower(trim($email)), 2);

        return mb_substr($local, 0, 1).self::DOTS.'@'.$domain;
    }

    /** "NRGY-7K4M-29QX" → "NRGY-••••-••QX": la persona lo reconoce sin revelar la parte aleatoria. */
    public static function folio(string $folio): string
    {
        $parts = explode('-', $folio);

        if (count($parts) !== 3) {
            return self::DOTS;
        }

        return $parts[0].'-••••-••'.mb_substr($parts[2], -2);
    }
}
