<?php

namespace App\Filament\Widgets;

use App\Domain\Metrics\EventMetrics;
use App\Filament\Widgets\Concerns\SelectedEvent;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class EventStatsOverview extends StatsOverviewWidget
{
    use InteractsWithPageFilters, SelectedEvent;

    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '60s';

    protected function getStats(): array
    {
        $event = $this->selectedEvent();

        if (! $event) {
            return [Stat::make('Sin eventos', '—')->description('Crea un evento para ver sus indicadores.')];
        }

        $m = EventMetrics::summary($event);

        return [
            Stat::make('Registros', number_format($m['tickets']))->description($event->name),
            Stat::make('Personas únicas', number_format($m['people']))
                ->description(number_format($m['returning_people']).' ya habían participado'),
            Stat::make('Intentos repetidos bloqueados', number_format($m['blocked'])),
            Stat::make('Clic en WhatsApp', number_format($m['whatsapp_clicks'])),
            Stat::make('Aceptan promociones', number_format($m['promo_opt_in'])),
        ];
    }
}
