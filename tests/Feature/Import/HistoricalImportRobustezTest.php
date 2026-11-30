<?php

use App\Domain\Import\HistoricalImport;
use App\Filament\Pages\ImportHistorical;
use App\Models\ConsentLog;
use App\Models\Event;
use App\Models\Person;
use App\Models\Ticket;
use App\Models\User;
use Filament\Facades\Filament;

use function Pest\Livewire\livewire;

const ROBUSTEZ_HEADER = 'ID,Nombre completo,Número de celular,Correo,Usuario de red social,Fecha de registro,Origen,Veces registrado';

/** CSV sintético; devuelve la ruta. */
function csvImportacion(array $lines, ?string $header = ROBUSTEZ_HEADER, string $sep = "\n", ?string $encoding = null): string
{
    $body = implode($sep, $header === null ? $lines : [$header, ...$lines]).$sep;
    if ($encoding) {
        $body = mb_convert_encoding($body, $encoding, 'UTF-8');
    }
    $path = tempnam(sys_get_temp_dir(), 'imp').'.csv';
    file_put_contents($path, $body);

    return $path;
}

function importador(): HistoricalImport
{
    return app(HistoricalImport::class);
}

// ---------- Fechas ----------

it('rechaza solo la fila con fecha no reconocida y conserva las demás', function () {
    $r = importador()->analyze(csvImportacion([
        '1,Prueba Uno,6671000001,,,25/03/2025 14:02:11,CSV,1',
        '2,Prueba Dos,6671000002,,,ayer en la tarde,CSV,1',
    ]));

    expect($r->accepted)->toBe(1)
        ->and($r->rejected)->toHaveCount(1)
        ->and($r->rejected[0]['row'])->toBe(2)
        ->and($r->rejected[0]['reason'])->toContain('Fecha de registro no reconocida')
        ->and($r->rejected[0]['reason'])->not->toContain('parse')->not->toContain('Trailing');
});

it('rechaza la fila con fecha vacía en lugar de usar la fecha de hoy', function () {
    $r = importador()->analyze(csvImportacion(['1,Prueba Uno,6671000001,,,,CSV,1']));
    expect($r->rejected)->toBe([['row' => 1, 'reason' => 'Fecha de registro vacía']]);

    importador()->commit($r, null, null);
    expect(Person::count())->toBe(0);
});

it('acepta fechas sin segundos y con a. m./p. m.', function (string $raw, string $expected) {
    $r = importador()->analyze(csvImportacion(["1,Prueba Uno,6671000001,,,{$raw},CSV,1"]));

    expect($r->rejected)->toBe([])
        ->and($r->rows[0]['registered_at']->format('Y-m-d H:i:s'))->toBe($expected);
})->with([
    ['25/03/2025 14:02', '2025-03-25 14:02:00'],
    ['25/03/2025 02:02:11 p. m.', '2025-03-25 14:02:11'],
    ['5/4/2025 9:05 AM', '2025-04-05 09:05:00'],
    ['2025-11-26 10:00', '2025-11-26 10:00:00'],
]);

it('rechaza fechas imposibles', function (string $raw) {
    $r = importador()->analyze(csvImportacion(["1,Prueba Uno,6671000001,,,{$raw},CSV,1"]));

    expect($r->rejected)->toHaveCount(1)->and($r->accepted)->toBe(0);
})->with(['31/02/2025 10:00:00', '25/03/2025 24:00:00', '25/03/2025 13:00 PM']);

it('una fecha mala no impide importar las demás filas', function () {
    $r = importador()->analyze(csvImportacion([
        '1,Prueba Uno,6671000001,,,25/03/2025 14:02:11,CSV,1',
        '2,Prueba Dos,6671000002,,,31/02/2025 10:00:00,CSV,1',
        '3,Prueba Tres,6671000003,,,2025-11-26 10:00:00,CSV,1',
    ]));
    importador()->commit($r, null, null);

    expect(Person::count())->toBe(2);
});

// ---------- Origen ----------

it('mapea el Origen sin importar mayúsculas ni espacios', function () {
    $e1 = Event::factory()->closed()->create();
    $e2 = Event::factory()->closed()->create();
    importador()->commit(importador()->analyze(csvImportacion([
        '1,Prueba Uno,6671000001,,,25/03/2025 14:02:11,csv,1',
        '2,Prueba Dos,6671000002,,,25/03/2025 14:02:11, Csv ,1',
        '3,Prueba Tres,6671000003,,,25/03/2025 14:02:11,EXCEL,1',
        '4,Prueba Cuatro,6671000004,,,25/03/2025 14:02:11,excel,1',
        '5,Prueba Cinco,6671000005,,,25/03/2025 14:02:11,AMBOS,1',
    ])), $e1, $e2);

    expect($e1->tickets()->count())->toBe(3)->and($e2->tickets()->count())->toBe(3);
});

it('reporta un Origen desconocido con su número de fila y valor', function () {
    $r = importador()->analyze(csvImportacion(['1,Prueba Uno,6671000001,,,25/03/2025 14:02:11,Formulario,1']));

    expect($r->rejected[0]['row'])->toBe(1)
        ->and($r->rejected[0]['reason'])->toContain('Origen desconocido')->toContain('Formulario');
});

it('cuenta en el análisis las filas por Origen, incluidas las vacías', function () {
    $r = importador()->analyze(csvImportacion([
        '1,Prueba Uno,6671000001,,,25/03/2025 14:02:11,,1',
        '2,Prueba Dos,6671000002,,,25/03/2025 14:02:11,Ambos,1',
    ]));

    expect($r->accepted)->toBe(2)->and($r->origins)->toBe(['CSV' => 0, 'Excel' => 0, 'Ambos' => 1, '' => 1]);
});

it('la página advierte cuando hay filas CSV y no se eligió evento', function () {
    Filament::setCurrentPanel('admin');
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    $report = importador()->analyze(csvImportacion(['1,Prueba Uno,6671000001,,,25/03/2025 14:02:11,CSV,1']));

    livewire(ImportHistorical::class)
        ->set('summary', ImportHistorical::summarize($report))
        ->assertSee('1 personas se importarán sin boleto');
});

// ---------- Consentimiento ----------

it('el importador no registra aviso de privacidad sino registro histórico', function () {
    $e1 = Event::factory()->closed()->create();
    $e2 = Event::factory()->closed()->create();
    $path = base_path('tests/fixtures/historico_sintetico.csv');
    importador()->commit(importador()->analyze($path), $e1, $e2);

    expect(ConsentLog::where('type', 'privacy')->count())->toBe(0)
        ->and(ConsentLog::where('type', 'historical')->where('channel', 'import')->count())->toBe(Ticket::where('source', 'import')->count())
        ->and(Ticket::where('source', 'import')->count())->toBe(7);

    importador()->commit(importador()->analyze($path), $e1, $e2);
    expect(ConsentLog::where('type', 'historical')->count())->toBe(7);
});

// ---------- Formato del archivo ----------

it('importa un CSV separado por punto y coma', function () {
    $path = csvImportacion(['1;Prueba Uno;6671000001;;;25/03/2025 14:02:11;CSV;1'], header: str_replace(',', ';', ROBUSTEZ_HEADER));

    expect(importador()->analyze($path)->accepted)->toBe(1);
});

it('importa un CSV en Windows-1252 con acentos', function () {
    $path = csvImportacion(['1,José Peña Prueba,6671000001,,,25/03/2025 14:02:11,CSV,1'], encoding: 'Windows-1252');

    expect(importador()->analyze($path)->rows[0]['full_name'])->toBe('José Peña Prueba');
});

it('rechaza un libro .xlsx con un mensaje que menciona CSV UTF-8', function () {
    $path = tempnam(sys_get_temp_dir(), 'imp').'.xlsx';
    Spatie\SimpleExcel\SimpleExcelWriter::create($path)->addRow(['ID' => 1])->close();

    expect(fn () => importador()->analyze($path))->toThrow(InvalidArgumentException::class, 'CSV UTF-8');
});

it('el número de fila cuenta las líneas en blanco', function () {
    $r = importador()->analyze(csvImportacion([
        '1,Prueba Uno,6671000001,,,25/03/2025 14:02:11,CSV,1',
        '',
        '3,Prueba Tres,123,,,25/03/2025 14:02:11,CSV,1',
    ]));

    expect($r->rejected[0]['row'])->toBe(3);
});

it('rechaza nombres de más de 255 caracteres', function () {
    $r = importador()->analyze(csvImportacion(['1,'.str_repeat('a', 256).',6671000001,,,25/03/2025 14:02:11,CSV,1']));

    expect($r->rejected[0]['reason'])->toBe('Nombre demasiado largo');
});

// ---------- Repetidos ----------

it('los celulares repetidos en el archivo no cuentan como existentes', function () {
    $r = importador()->commit(importador()->analyze(csvImportacion([
        '1,Prueba Uno,6671000001,,,25/03/2025 14:02:11,CSV,1',
        '2,Prueba Uno,6671000001,,,26/03/2025 14:02:11,CSV,1',
    ])), null, null);

    expect($r->created)->toBe(1)->and($r->updated)->toBe(0)->and($r->repeated)->toBe(1);
});

it('una persona existente repetida en el archivo cuenta una vez como existente', function () {
    Person::factory()->create(['phone' => '+526671000001']);
    $r = importador()->commit(importador()->analyze(csvImportacion([
        '1,Prueba Uno,6671000001,,,25/03/2025 14:02:11,CSV,1',
        '2,Prueba Uno,6671000001,,,26/03/2025 14:02:11,CSV,1',
    ])), null, null);

    expect($r->updated)->toBe(1)->and($r->repeated)->toBe(1)->and($r->created)->toBe(0);
});

// ---------- Red social ----------

it('limpia el usuario de red social en sus variantes', function (string $raw, ?string $expected) {
    $r = importador()->analyze(csvImportacion(["1,Prueba Uno,6671000001,,\"{$raw}\",25/03/2025 14:02:11,CSV,1"]));

    expect($r->rows[0]['social'])->toBe($expected);
})->with([
    ['https://www.instagram.com/prueba.uno/?hl=es', 'prueba.uno'],
    ['instagram.com/prueba.uno', 'prueba.uno'],
    ['www.instagram.com/prueba.uno', 'prueba.uno'],
    ['https://www.facebook.com/profile.php?id=100000000000001', 'profile.php?id=100000000000001'],
    ['https://www.tiktok.com/@prueba', 'prueba'],
    ['@@prueba', 'prueba'],
    ['@anaruiz', 'anaruiz'],
    ['Marta López', 'Marta López'],
    ['   ', null],
]);

// ---------- Volumen ----------

it('importar 500 filas usa pocas consultas por fila y reimportar no duplica', function () {
    $e1 = Event::factory()->closed()->create();
    $e2 = Event::factory()->closed()->create();
    $origins = ['CSV', 'Excel', 'Ambos'];
    $lines = [];
    for ($i = 1; $i <= 500; $i++) {
        $lines[] = "{$i},Prueba {$i},667".str_pad((string) (2000000 + $i), 7, '0', STR_PAD_LEFT).",,,25/03/2025 14:02:11,{$origins[$i % 3]},1";
    }
    $path = csvImportacion($lines);
    $report = importador()->analyze($path);

    DB::enableQueryLog();
    importador()->commit($report, $e1, $e2);
    $queries = count(DB::getQueryLog());
    DB::disableQueryLog();

    $tickets = Ticket::count();
    $again = importador()->commit(importador()->analyze($path), $e1, $e2);

    expect($queries)->toBeLessThanOrEqual(2000)
        ->and($again->created)->toBe(0)
        ->and(Ticket::count())->toBe($tickets);
});
