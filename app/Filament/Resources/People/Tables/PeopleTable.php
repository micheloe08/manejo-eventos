<?php

namespace App\Filament\Resources\People\Tables;

use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class PeopleTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('full_name')->label('Nombre')->searchable(),
                TextColumn::make('phone')->label('Celular')->searchable(),
                TextColumn::make('email')->label('Correo')->searchable()->placeholder('—'),
                TextColumn::make('tickets_count')->counts('tickets')->label('Eventos')->sortable(),
                IconColumn::make('promo_consent')->label('Promociones')->boolean(),
            ])
            ->filters([TernaryFilter::make('promo_consent')->label('Acepta promociones')])
            ->recordActions([ViewAction::make()]);
    }
}
