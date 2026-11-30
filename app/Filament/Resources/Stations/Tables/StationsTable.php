<?php

namespace App\Filament\Resources\Stations\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class StationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('logo_path')->label('Logo')->disk('public'),
                TextColumn::make('name')->label('Nombre')->searchable(),
                TextColumn::make('folio_prefix')->label('Prefijo'),
                ColorColumn::make('color_primary')->label('Principal'),
                ColorColumn::make('color_secondary')->label('Acento'),
                TextColumn::make('events_count')->counts('events')->label('Eventos'),
            ])
            ->recordActions([EditAction::make()]);
    }
}
