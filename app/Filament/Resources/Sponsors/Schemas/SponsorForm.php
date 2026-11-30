<?php

namespace App\Filament\Resources\Sponsors\Schemas;

use App\Support\Phone;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class SponsorForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->label('Nombre')->required()->maxLength(150),
            TextInput::make('contact_name')->label('Contacto')->maxLength(150),
            TextInput::make('contact_phone')->label('Teléfono del contacto')->tel()
                ->dehydrateStateUsing(fn ($state) => Phone::normalize($state)),
            FileUpload::make('logo_path')->label('Logo')->image()->maxSize(1024)->disk('public')->directory('sponsors'),
        ]);
    }
}
