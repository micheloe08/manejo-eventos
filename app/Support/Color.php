<?php

namespace App\Support;

final class Color
{
    /** Devuelve blanco si el contraste WCAG con blanco es ≥ 4.5; si no, casi negro. */
    public static function readableTextOn(string $hex): string
    {
        $hex = ltrim($hex, '#');

        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }

        [$r, $g, $b] = array_map(
            fn (string $c) => self::channel(hexdec($c) / 255),
            str_split(substr($hex, 0, 6), 2),
        );

        $luminance = 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
        $contrastWithWhite = 1.05 / ($luminance + 0.05);

        return $contrastWithWhite >= 4.5 ? '#ffffff' : '#111111';
    }

    private static function channel(float $c): float
    {
        return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
    }
}
