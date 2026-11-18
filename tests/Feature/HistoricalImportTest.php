<?php

use App\Domain\Import\HistoricalImport;
use App\Models\ConsentLog;
use App\Models\Event;
use App\Models\Person;
use App\Models\Ticket;

function fixture(): string
{
    return base_path('tests/fixtures/historico_sintetico.csv');
}

it('analiza sin escribir nada y reporta rechazos con motivo', function () {
    $r = app(HistoricalImport::class)->analyze(fixture());

    expect($r->accepted)->toBe(6)
        ->and($r->rejected)->toBe([['row' => 5, 'reason' => 'Celular inválido']])
        ->and(Person::count())->toBe(0);
});

it('normaliza correo y guarda inválidos como nulo', function () {
    $imp = app(HistoricalImport::class);
    $imp->commit($imp->analyze(fixture()), null, null);

    expect(Person::where('phone', '+526671000001')->first()->email)->toBe('ana@gmail.com')
        ->and(Person::where('phone', '+526671000002')->first()->email)->toBeNull()
        ->and(Person::where('phone', '+526671000003')->first()->email)->toBeNull();
});

it('limpia el usuario de red social', function () {
    $imp = app(HistoricalImport::class);
    $imp->commit($imp->analyze(fixture()), null, null);

    expect(Person::where('phone', '+526671000001')->first()->social_handle)->toBe('anaruiz')
        ->and(Person::where('phone', '+526671000002')->first()->social_handle)->toBe('luist')
        ->and(Person::where('phone', '+526671000003')->first()->social_handle)->toBe('Marta López');
});

it('interpreta fechas dd/mm/aaaa y aaaa-mm-dd', function () {
    $r = app(HistoricalImport::class)->analyze(fixture());

    expect($r->rows[0]['registered_at']->format('Y-m-d H:i'))->toBe('2025-03-25 14:02')
        ->and($r->rows[1]['registered_at']->format('Y-m-d'))->toBe('2025-04-05')
        ->and($r->rows[2]['registered_at']->format('Y-m-d'))->toBe('2025-11-26');
});

it('mapea Origen a eventos pasados con folio y fecha original', function () {
    $e1 = Event::factory()->closed()->create();
    $e2 = Event::factory()->closed()->create();
    $imp = app(HistoricalImport::class);
    $r = $imp->commit($imp->analyze(fixture()), $e1, $e2);

    expect($e1->tickets()->count())->toBe(3)   // CSV x2 + Ambos
        ->and($e2->tickets()->count())->toBe(4)  // Excel x3 + Ambos
        ->and($r->created)->toBe(6)
        ->and(Ticket::where('source', 'import')->count())->toBe(7)
        ->and($e1->tickets()->first()->created_at->format('Y-m-d'))->toBe('2025-03-25');
});

it('importa sin consentimiento de promociones', function () {
    $imp = app(HistoricalImport::class);
    $imp->commit($imp->analyze(fixture()), Event::factory()->closed()->create(), null);

    expect(Person::where('promo_consent', true)->count())->toBe(0)
        ->and(ConsentLog::where('type', 'promo_in')->count())->toBe(0);
});

it('reimportar el mismo archivo no duplica', function () {
    $e1 = Event::factory()->closed()->create();
    $imp = app(HistoricalImport::class);
    $imp->commit($imp->analyze(fixture()), $e1, null);
    $r = $imp->commit($imp->analyze(fixture()), $e1, null);

    expect($r->created)->toBe(0)->and(Person::count())->toBe(6)->and($e1->tickets()->count())->toBe(3);
});

it('no sobrescribe a personas que ya existen en el sistema', function () {
    Person::factory()->create(['phone' => '+526671000001', 'full_name' => 'Ana Ruiz Actual', 'email' => 'actual@ejemplo.mx']);
    $imp = app(HistoricalImport::class);
    $r = $imp->commit($imp->analyze(fixture()), null, null);

    expect(Person::where('phone', '+526671000001')->first()->full_name)->toBe('Ana Ruiz Actual')
        ->and($r->updated)->toBe(1);
});

it('rechaza un archivo con columnas distintas', function () {
    $path = tempnam(sys_get_temp_dir(), 'csv').'.csv';
    file_put_contents($path, "a,b\n1,2\n");

    app(HistoricalImport::class)->analyze($path);
})->throws(InvalidArgumentException::class);
