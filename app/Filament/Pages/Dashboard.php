<?php

namespace App\Filament\Pages;

use App\Models\Event;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Schema;

class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    protected static ?string $title = 'Inicio';

    public function filtersForm(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('event_id')->label('Evento')
                ->options(fn () => Event::orderByDesc('registration_opens_at')->pluck('name', 'id'))
                ->default(fn () => Event::current()?->id)
                ->selectablePlaceholder(false),
        ]);
    }
}
