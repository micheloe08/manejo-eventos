<?php

namespace App\Filament\Resources\People\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class PersonInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            TextEntry::make('full_name')->label('Nombre'),
            TextEntry::make('phone')->label('Celular'),
            TextEntry::make('email')->label('Correo')->placeholder('—'),
            TextEntry::make('social_handle')->label('Red social')->placeholder('—'),
            IconEntry::make('promo_consent')->label('Acepta promociones')->boolean(),
            TextEntry::make('created_at')->label('Primera vez')->dateTime('d/m/Y'),
        ]);
    }
}
