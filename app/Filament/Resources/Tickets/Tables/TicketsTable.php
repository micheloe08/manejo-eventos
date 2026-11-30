<?php

namespace App\Filament\Resources\Tickets\Tables;

use App\Models\Event;
use Filament\Actions\Action;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class TicketsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('folio')->label('Folio')->searchable()->copyable(),
                TextColumn::make('full_name')->label('Nombre')->searchable(),
                TextColumn::make('person.phone')->label('Celular')->searchable()
                    ->formatStateUsing(fn ($state) => substr($state, 3)),
                TextColumn::make('event.name')->label('Evento'),
                TextColumn::make('sponsor.name')->label('Patrocinador')->placeholder('—'),
                TextColumn::make('source')->label('Origen')->badge()->formatStateUsing(fn ($state) => $state->label()),
                IconColumn::make('whatsapp_clicked_at')->label('WhatsApp')->boolean()->getStateUsing(fn ($record) => (bool) $record->whatsapp_clicked_at),
                TextColumn::make('created_at')->label('Registro')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('event_id')->label('Evento')
                    ->options(fn () => Event::orderByDesc('registration_opens_at')->pluck('name', 'id'))
                    ->default(fn () => Event::current()?->id),
            ])
            ->headerActions([
                Action::make('excel')->label('Descargar Excel')->icon('heroicon-o-arrow-down-tray')
                    ->visible(fn () => auth()->user()?->isAdmin())
                    ->url(function ($livewire) {
                        $id = $livewire->getTableFilterState('event_id')['value'] ?? Event::current()?->id;
                        $event = $id ? Event::find($id) : null;

                        return $event ? route('panel.tickets.export', $event) : null;
                    })
                    ->disabled(fn ($livewire) => blank($livewire->getTableFilterState('event_id')['value'] ?? null)),
            ]);
    }
}
