<?php

namespace App\Support;

final class Phone
{
    /**
     * Normaliza un celular mexicano a E.164 (+52 + 10 dígitos). Devuelve null si no es válido.
     */
    public static function normalize(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $raw = trim($raw);

        // Un "+" con un código de país distinto de 52 no es un celular mexicano.
        if (str_starts_with($raw, '+') && ! str_starts_with(preg_replace('/[^\d+]/', '', $raw), '+52')) {
            return null;
        }

        $digits = preg_replace('/\D/', '', $raw);

        $digits = match (true) {
            strlen($digits) === 13 && str_starts_with($digits, '521') => substr($digits, 3),
            strlen($digits) === 13 && (str_starts_with($digits, '044') || str_starts_with($digits, '045')) => substr($digits, 3),
            strlen($digits) === 12 && str_starts_with($digits, '52') => substr($digits, 2),
            default => $digits,
        };

        // Los números mexicanos de 10 dígitos nunca empiezan con 0 ni con 1.
        return strlen($digits) === 10 && $digits[0] !== '0' && $digits[0] !== '1' ? '+52'.$digits : null;
    }
}
