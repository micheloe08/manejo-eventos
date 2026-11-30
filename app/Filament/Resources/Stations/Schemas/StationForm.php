<?php

namespace App\Filament\Resources\Stations\Schemas;

use App\Support\Phone;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class StationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->label('Nombre')->required()->maxLength(120)
                ->live(onBlur: true)
                ->afterStateUpdated(fn ($state, callable $set, $get) => $get('slug') ? null : $set('slug', Str::slug($state))),
            TextInput::make('slug')->label('Identificador (URL)')->required()->alphaDash()->unique(ignoreRecord: true),
            TextInput::make('folio_prefix')->label('Prefijo de folio')->required()->regex('/^[A-Z]{2,6}$/')
                ->helperText('2 a 6 letras mayúsculas, p. ej. NRGY')->unique(ignoreRecord: true),
            TextInput::make('whatsapp_number')->label('WhatsApp de la estación')->tel()
                ->helperText('10 dígitos. Se usa si el evento no tiene número propio.')
                ->rule(fn () => function ($attr, $value, $fail) {
                    if (filled($value) && Phone::normalize($value) === null) {
                        $fail('Ingresa un celular de 10 dígitos');
                    }
                })
                ->dehydrateStateUsing(fn ($state) => Phone::normalize($state)),
            ColorPicker::make('color_primary')->label('Color principal')->required()->regex('/^#[0-9a-fA-F]{6}$/'),
            ColorPicker::make('color_secondary')->label('Color de acento')->required()->regex('/^#[0-9a-fA-F]{6}$/'),
            FileUpload::make('logo_path')->label('Logo')->image()->maxSize(1024)->disk('public')->directory('stations')->columnSpanFull(),
        ]);
    }
}
