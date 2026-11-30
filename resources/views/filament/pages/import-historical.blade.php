<x-filament-panels::page>
    <form wire:submit="analyze" class="space-y-4">
        {{ $this->form }}

        <x-filament::button type="submit">Analizar archivo</x-filament::button>
    </form>

    @if ($summary)
        @php
            $origins = $summary['origins'] ?? ['CSV' => 0, 'Excel' => 0, 'Ambos' => 0, '' => 0];
            $sinEvento1 = blank($data['evento1'] ?? null) ? $origins['CSV'] + $origins['Ambos'] : 0;
            $sinEvento2 = blank($data['evento2'] ?? null) ? $origins['Excel'] + $origins['Ambos'] : 0;
        @endphp

        <x-filament::section heading="Resultado del análisis">
            <p class="text-base">{{ $summary['accepted'] }} filas listas para importar. {{ count($summary['rejected']) }} rechazadas.</p>
            <p class="mt-1 text-sm">Por origen: CSV {{ $origins['CSV'] }}, Excel {{ $origins['Excel'] }}, Ambos {{ $origins['Ambos'] }}, sin origen {{ $origins[''] }}.</p>

            @if ($sinEvento1 > 0)
                <p class="mt-2 text-sm font-semibold text-warning-600">{{ $sinEvento1 }} personas se importarán sin boleto porque no elegiste el evento para Origen = CSV.</p>
            @endif
            @if ($sinEvento2 > 0)
                <p class="mt-2 text-sm font-semibold text-warning-600">{{ $sinEvento2 }} personas se importarán sin boleto porque no elegiste el evento para Origen = Excel.</p>
            @endif
            @if ($origins[''] > 0)
                <p class="mt-2 text-sm">{{ $origins[''] }} filas sin Origen: entran sin boleto.</p>
            @endif

            @if (count($summary['rejected']))
                <ul class="mt-3 list-disc ps-5 text-sm">
                    @foreach (array_slice($summary['rejected'], 0, 50) as $r)
                        <li>Fila {{ $r['row'] }}: {{ $r['reason'] }}</li>
                    @endforeach
                </ul>
                @if (count($summary['rejected']) > 50)
                    <p class="mt-1 text-sm text-gray-500">y {{ count($summary['rejected']) - 50 }} más.</p>
                @endif
            @endif

            <p class="mt-3 text-sm text-gray-500">Las personas importadas entran sin consentimiento de promociones. Si una persona ya existe, no se sobrescriben sus datos.</p>

            <div class="mt-4">
                <x-filament::button wire:click="import" color="success">Importar</x-filament::button>
            </div>
        </x-filament::section>
    @endif
</x-filament-panels::page>
