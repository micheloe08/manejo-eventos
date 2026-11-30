<?php

namespace App\Filament\Resources\Events\Tables;

use App\Models\Event;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EventsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('registration_opens_at', 'desc')
            ->columns([
                TextColumn::make('name')->label('Evento')->searchable(),
                TextColumn::make('station.name')->label('Estación'),
                TextColumn::make('eventType.name')->label('Tipo'),
                TextColumn::make('registration_opens_at')->label('Abre')->dateTime('d/m/Y H:i'),
                TextColumn::make('registration_closes_at')->label('Cierra')->dateTime('d/m/Y H:i'),
                IconColumn::make('is_published')->label('Publicado')->boolean(),
                TextColumn::make('tickets_count')->counts('tickets')->label('Registros'),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('ver')->label('Ver página')->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (Event $record) => route('event.show', $record), shouldOpenInNewTab: true)
                    ->visible(fn (Event $record) => $record->is_published),
            ]);
    }
}
