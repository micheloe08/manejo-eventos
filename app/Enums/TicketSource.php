<?php

namespace App\Enums;

enum TicketSource: string
{
    case Web = 'web';
    case Panel = 'panel';
    case Import = 'import';

    public function label(): string
    {
        return match ($this) {
            self::Web => 'Web',
            self::Panel => 'Panel',
            self::Import => 'Importado',
        };
    }
}
