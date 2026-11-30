<?php

uses(Tests\TestCase::class, Illuminate\Foundation\Testing\RefreshDatabase::class);

use App\Domain\Registration\TicketExport;
use App\Models\Event;
use App\Models\Person;
use App\Models\Ticket;
use Spatie\SimpleExcel\SimpleExcelReader;

/** Ejecuta la exportación y devuelve [filas, nombre de archivo, ruta xlsx]. */
function qaExport(Event $e): array
{
    $res = TicketExport::stream($e);
    ob_start();
    $res->sendContent();
    $bin = ob_get_clean();
    $path = tempnam(sys_get_temp_dir(), 'qaexp').'.xlsx';
    file_put_contents($path, $bin);

    return [SimpleExcelReader::create($path)->noHeaderRow()->getRows()->all(), $res->getFile()?->getFilename(), $path, $res];
}

afterEach(function () {
    // No dejar exportaciones de prueba en storage.
    foreach (glob(storage_path('app/private/exports/*.xlsx')) ?: [] as $f) {
        @unlink($f);
    }
});

it('solo los nombres que empiezan con = llevan apóstrofo; acentos y emojis sobreviven', function (string $name, string $expected) {
    $e = Event::factory()->create();
    Ticket::factory()->for($e)->create(['full_name' => $name]);
    expect(qaExport($e)[0][1][2])->toBe($expected);
})->with([
    ['=1+1', "'=1+1"],
    ['+52 667 100 0001', '+52 667 100 0001'],
    ['-Prueba Uno', '-Prueba Uno'],
    ['@prueba', '@prueba'],
    ['José Ñúñez Prueba', 'José Ñúñez Prueba'],
    ['Prueba 🎸🤘 Uno', 'Prueba 🎸🤘 Uno'],
]);

it('XLSX: las celdas de texto se escriben como cadenas, no como fórmulas', function () {
    $e = Event::factory()->create();
    Ticket::factory()->for($e)->create(['full_name' => '=HYPERLINK("http://x","clic")']);
    [, , $path] = qaExport($e);
    $zip = new ZipArchive;
    $zip->open($path);
    $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
    expect($sheet)->not->toContain('<f>');
});

it('texto de 2,000 caracteres (máx. long_text) se exporta íntegro', function () {
    $e = Event::factory()->create();
    $e->allQuestions()->create(['key' => 'larga', 'label' => 'Larga', 'type' => 'long_text', 'sort' => 1]);
    $txt = str_repeat('Ñandú áéíóú 🎸 ', 125);
    Ticket::factory()->for($e)->create(['answers' => ['larga' => $txt]]);
    expect(qaExport($e)[0][1][9])->toBe($txt);
});

it('texto > 32,767 caracteres (límite de celda Excel) no rompe la exportación', function () {
    $e = Event::factory()->create();
    $e->allQuestions()->create(['key' => 'larga', 'label' => 'Larga', 'type' => 'long_text', 'sort' => 1]);
    Ticket::factory()->for($e)->create(['answers' => ['larga' => str_repeat('a', 40000)]]);
    expect(mb_strlen(qaExport($e)[0][1][9]))->toBeLessThanOrEqual(32767);
});

it('opción múltiple se une con coma; respuesta booleana true/false → Sí/No', function () {
    $e = Event::factory()->create();
    $e->allQuestions()->create(['key' => 'bandas', 'label' => 'Bandas', 'type' => 'multi_choice', 'options' => ['Uno', 'Dos', 'Tres'], 'sort' => 1]);
    $e->allQuestions()->create(['key' => 'mayor', 'label' => '¿Mayor de edad?', 'type' => 'boolean', 'sort' => 2]);
    Ticket::factory()->for($e)->create(['answers' => ['bandas' => ['Uno', 'Tres'], 'mayor' => true]]);
    Ticket::factory()->for($e)->create(['answers' => ['bandas' => [], 'mayor' => false]]);
    $rows = qaExport($e)[0];
    expect(array_slice($rows[1], -2))->toBe(['Uno, Tres', 'Sí'])
        ->and(array_slice($rows[2], -2))->toBe(['', 'No']);
});

it('respuesta booleana guardada como "1"/"0" (panel Select o formulario web) se exporta Sí/No', function (mixed $stored, string $expected) {
    $e = Event::factory()->create();
    $e->allQuestions()->create(['key' => 'mayor', 'label' => '¿Mayor de edad?', 'type' => 'boolean', 'sort' => 1]);
    Ticket::factory()->for($e)->create(['answers' => ['mayor' => $stored]]);
    expect(qaExport($e)[0][1][9])->toBe($expected);
})->with([['1', 'Sí'], ['0', 'No'], [1, 'Sí'], ['true', 'Sí']]);

it('respuesta numérica negativa no debería exportarse con apóstrofo', function () {
    $e = Event::factory()->create();
    $e->allQuestions()->create(['key' => 'n', 'label' => 'Número', 'type' => 'number', 'sort' => 1]);
    Ticket::factory()->for($e)->create(['answers' => ['n' => '-5']]);
    expect(qaExport($e)[0][1][9])->toBe('-5');
});

it('preguntas archivadas aparecen como columna', function () {
    $e = Event::factory()->create();
    $e->allQuestions()->create(['key' => 'vieja', 'label' => 'Archivada', 'type' => 'short_text', 'sort' => 1, 'archived_at' => now()]);
    Ticket::factory()->for($e)->create(['answers' => ['vieja' => 'valor viejo']]);
    $rows = qaExport($e)[0];
    expect(end($rows[0]))->toBe('Archivada')->and(end($rows[1]))->toBe('valor viejo');
});

it('evento sin tickets produce solo el encabezado', function () {
    $rows = qaExport(Event::factory()->create())[0];
    expect($rows)->toHaveCount(1)->and($rows[0][0])->toBe('Folio');
});

it('nombre de archivo con acentos se translitera a slug ASCII', function () {
    $e = Event::factory()->create(['name' => 'Tributo Ñandú José Peña 2025']);
    $res = TicketExport::stream($e);
    expect($res->headers->get('content-disposition'))->toContain('tributo-nandu-jose-pena-2025-registros.xlsx');
});

it('nombre de evento sin caracteres sluggeables no produce archivo "-registros.xlsx"', function () {
    $e = Event::factory()->create(['name' => '🎸🤘']);
    $res = TicketExport::stream($e);
    expect($res->headers->get('content-disposition'))->not->toContain('filename=-registros.xlsx');
});

it('tickets importados exportan Origen "Importado" y celular de 10 dígitos', function () {
    $e = Event::factory()->create();
    $p = Person::factory()->create(['phone' => '+526671000001']);
    Ticket::factory()->for($e)->for($p)->create(['source' => 'import']);
    $row = qaExport($e)[0][1];
    expect($row[3])->toBe('6671000001')->and($row[6])->toBe('Importado');
});

it('3,000 tickets: tiempo y memoria razonables, todas las filas presentes', function () {
    $e = Event::factory()->create();
    $e->allQuestions()->create(['key' => 'red_social', 'label' => 'Red social', 'type' => 'short_text', 'sort' => 1]);
    $station = $e->station;
    $now = now();
    $people = [];
    for ($i = 1; $i <= 3000; $i++) {
        $people[] = ['uuid' => (string) Str::uuid(), 'phone' => '+52667'.str_pad((string) (3000000 + $i), 7, '0', STR_PAD_LEFT),
            'full_name' => "Prueba {$i}", 'created_at' => $now, 'updated_at' => $now];
    }
    foreach (array_chunk($people, 500) as $c) {
        DB::table('people')->insert($c);
    }
    $ids = DB::table('people')->orderBy('id')->pluck('id');
    $tickets = [];
    foreach ($ids as $k => $pid) {
        $tickets[] = ['uuid' => (string) Str::uuid(), 'event_id' => $e->id, 'person_id' => $pid, 'folio' => sprintf('QA-%06d', $k),
            'full_name' => "Prueba {$k}", 'answers' => json_encode(['red_social' => "prueba{$k}"]), 'source' => 'web',
            'created_at' => $now, 'updated_at' => $now];
    }
    foreach (array_chunk($tickets, 500) as $c) {
        DB::table('tickets')->insert($c);
    }

    $m0 = memory_get_usage(true);
    $t0 = microtime(true);
    [$rows] = qaExport($e);
    $dt = microtime(true) - $t0;
    fwrite(STDERR, sprintf("\n[QA] export 3000 tickets: %.2fs, +%.0f MB, pico %.0f MB\n", $dt, (memory_get_usage(true) - $m0) / 1048576, memory_get_peak_usage(true) / 1048576));
    expect($rows)->toHaveCount(3001)->and($dt)->toBeLessThan(30.0);
});
