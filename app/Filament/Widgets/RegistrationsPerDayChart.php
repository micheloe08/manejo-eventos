<?php

namespace App\Filament\Widgets;

use App\Domain\Metrics\EventMetrics;
use App\Filament\Widgets\Concerns\SelectedEvent;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Support\Carbon;

class RegistrationsPerDayChart extends ChartWidget
{
    use InteractsWithPageFilters, SelectedEvent;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected ?string $heading = 'Registros por día';

    protected ?string $pollingInterval = '60s';

    protected function getData(): array
    {
        $event = $this->selectedEvent();
        $days = $event ? EventMetrics::perDay($event) : [];

        return [
            'datasets' => [
                ['label' => 'Nuevos', 'data' => array_column($days, 'new'), 'backgroundColor' => '#4f46e5', 'stack' => 'd'],
                ['label' => 'Repetidos bloqueados', 'data' => array_column($days, 'blocked'), 'backgroundColor' => '#a5b4fc', 'stack' => 'd'],
            ],
            'labels' => array_map(fn ($d) => Carbon::parse($d)->translatedFormat('j M'), array_keys($days)),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
