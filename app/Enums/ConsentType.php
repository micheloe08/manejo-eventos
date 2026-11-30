<?php

namespace App\Enums;

enum ConsentType: string
{
    case Privacy = 'privacy';
    case PromoIn = 'promo_in';
    case PromoOut = 'promo_out';
    /** Persona traída del archivo histórico: no aceptó el aviso en este sistema. */
    case Historical = 'historical';

    public function label(): string
    {
        return match ($this) {
            self::Privacy => 'Aviso de privacidad',
            self::PromoIn => 'Acepta promociones',
            self::PromoOut => 'Rechaza promociones',
            self::Historical => 'Registro histórico (importado)',
        };
    }
}
