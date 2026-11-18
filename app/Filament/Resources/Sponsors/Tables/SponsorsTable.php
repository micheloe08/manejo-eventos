<?php

namespace App\Filament\Resources\Sponsors\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SponsorsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('logo_path')->label('Logo')->disk('public'),
                TextColumn::make('name')->label('Nombre')->searchable()->sortable(),
                TextColumn::make('contact_name')->label('Contacto'),
                TextColumn::make('events_count')->counts('events')->label('Eventos')->sortable(),
            ])
            ->recordActions([EditAction::make()]);
    }
}
