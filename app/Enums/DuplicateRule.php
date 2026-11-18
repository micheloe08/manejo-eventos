<?php

namespace App\Enums;

enum DuplicateRule: string
{
    case Off = 'off';
    case PerEvent = 'per_event';
    case PerSponsor = 'per_sponsor';

    public function label(): string
    {
        return match ($this) {
            self::Off => 'Sin regla (se permiten repetidos)',
            self::PerEvent => 'Un registro por celular en el evento',
            self::PerSponsor => 'Un registro por celular por patrocinador',
        };
    }
}
