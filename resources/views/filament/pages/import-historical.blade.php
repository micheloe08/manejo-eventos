<x-filament-panels::page>
    <form wire:submit="analyze" class="space-y-4">
        {{ $this->form }}

        <x-filament::button type="submit">Analizar archivo</x-filament::button>
    </form>

    @if ($summary)
        <x-filament::section heading="Resultado del análisis">
            <p class="text-base">{{ $summary['accepted'] }} filas listas para importar. {{ count($summary['rejected']) }} rechazadas.</p>

            @if (count($summary['rejected']))
                <ul class="mt-3 list-disc ps-5 text-sm">
                    @foreach (array_slice($summary['rejected'], 0, 50) as $r)
                        <li>Fila {{ $r['row'] }}: {{ $r['reason'] }}</li>
                    @endforeach
                </ul>
            @endif

            <p class="mt-3 text-sm text-gray-500">Las personas importadas entran sin consentimiento de promociones. Si una persona ya existe, no se sobrescriben sus datos.</p>

            <div class="mt-4">
                <x-filament::button wire:click="import" color="success">Importar</x-filament::button>
            </div>
        </x-filament::section>
    @endif
</x-filament-panels::page>
