<?php

namespace App\Filament\Resources\People\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TicketsRelationManager extends RelationManager
{
    protected static string $relationship = 'tickets';

    protected static ?string $title = 'Boletos';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('folio')
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('folio')->label('Folio'),
                TextColumn::make('event.name')->label('Evento'),
                TextColumn::make('sponsor.name')->label('Patrocinador')->placeholder('—'),
                TextColumn::make('source')->label('Origen')->formatStateUsing(fn ($state) => $state->label()),
                TextColumn::make('created_at')->label('Fecha')->dateTime('d/m/Y H:i'),
            ]);
    }
}
