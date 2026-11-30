<?php

uses(Tests\TestCase::class, Illuminate\Foundation\Testing\RefreshDatabase::class);

use App\Domain\Import\HistoricalImport;
use App\Models\Event;
use App\Models\Person;
use App\Models\Ticket;

const QA_HEADER = 'ID,Nombre completo,Número de celular,Correo,Usuario de red social,Fecha de registro,Origen,Veces registrado';

/** Escribe un CSV sintético y devuelve su ruta. */
function qaCsv(array $lines, bool $bom = true, string $eol = "\n", ?string $header = QA_HEADER, ?string $toEncoding = null): string
{
    $body = implode($eol, $header === null ? $lines : [$header, ...$lines]).$eol;
    if ($toEncoding) {
        $body = mb_convert_encoding($body, $toEncoding, 'UTF-8');
    }
    $path = tempnam(sys_get_temp_dir(), 'qa').'.csv';
    file_put_contents($path, ($bom ? "\xEF\xBB\xBF" : '').$body);

    return $path;
}

function qaImp(): HistoricalImport
{
    return app(HistoricalImport::class);
}

$ok = '1,Prueba Uno,6671000001,uno@ejemplo.mx,@uno,25/03/2025 14:02:11,CSV,1';

// ---------- Codificación / formato del archivo ----------

it('acepta archivo SIN BOM', function () use ($ok) {
    expect(qaImp()->analyze(qaCsv([$ok], bom: false))->accepted)->toBe(1);
});

it('acepta finales de línea Windows CRLF sin dejar \r en el último campo', function () use ($ok) {
    $r = qaImp()->analyze(qaCsv([$ok, '2,Prueba Dos,6671000002,,,25/03/2025 14:02:11,Ambos,1'], eol: "\r\n"));
    expect($r->accepted)->toBe(2)->and($r->rows[1]['origin'])->toBe('Ambos');
});

it('CSV con columnas que no corresponden se rechaza con mensaje claro en español (no 500)', function () {
    $path = qaCsv(['1;Prueba Uno'], header: 'ID;Nombre');
    expect(fn () => qaImp()->analyze($path))->toThrow(InvalidArgumentException::class, 'faltan estas columnas');
});

it('CSV con punto y coma debería importarse (autodetección de delimitador)', function () {
    $path = qaCsv(['1;Prueba Uno;6671000001;;;25/03/2025 14:02:11;CSV;1'], header: str_replace(',', ';', QA_HEADER));
    expect(qaImp()->analyze($path)->accepted)->toBe(1);
});

it('archivo Windows-1252 con acentos debería importarse o rechazarse con mensaje de codificación', function () {
    $path = qaCsv(['1,José Peña Prueba,6671000001,,,25/03/2025 14:02:11,CSV,1'], bom: false, toEncoding: 'Windows-1252');
    try {
        $r = qaImp()->analyze($path);
        expect(mb_check_encoding($r->rows[0]['full_name'], 'UTF-8'))->toBeTrue()
            ->and($r->rows[0]['full_name'])->toBe('José Peña Prueba');
    } catch (InvalidArgumentException $e) {
        expect($e->getMessage())->toContain('codificación');
    }
});

it('columnas reordenadas se mapean por nombre', function () {
    $h = 'Origen,Correo,Nombre completo,ID,Número de celular,Usuario de red social,Fecha de registro,Veces registrado';
    $r = qaImp()->analyze(qaCsv(['Excel,uno@ejemplo.mx,Prueba Uno,1,6671000001,@uno,25/03/2025 14:02:11,1'], header: $h));
    expect($r->rows[0])->toMatchArray(['phone' => '+526671000001', 'full_name' => 'Prueba Uno', 'origin' => 'Excel', 'social' => 'uno']);
});

it('columna extra se ignora', function () use ($ok) {
    $r = qaImp()->analyze(qaCsv([$ok.',extra'], header: QA_HEADER.',Notas'));
    expect($r->accepted)->toBe(1);
});

it('columna faltante se rechaza con InvalidArgumentException', function () {
    $h = 'ID,Nombre completo,Número de celular,Correo,Usuario de red social,Fecha de registro,Origen';
    expect(fn () => qaImp()->analyze(qaCsv(['1,Prueba Uno,6671000001,,,25/03/2025 14:02:11,CSV'], header: $h)))
        ->toThrow(InvalidArgumentException::class);
});

it('fila con menos celdas que el encabezado no truena', function () {
    $r = qaImp()->analyze(qaCsv(['1,Prueba Uno,6671000001,,,2025-03-25 10:00:00']));
    expect($r->accepted)->toBe(1)->and($r->rows[0]['origin'])->toBe('');
});

it('campos entrecomillados con comas y comillas dobles', function () {
    $r = qaImp()->analyze(qaCsv(['1,"Prueba, Uno ""Tito""",6671000001,,"texto, libre",25/03/2025 14:02:11,CSV,1']));
    expect($r->rows[0]['full_name'])->toBe('Prueba, Uno "Tito"')->and($r->rows[0]['social'])->toBe('texto, libre');
});

it('filas vacías intermedias y líneas en blanco al final no generan rechazos', function () use ($ok) {
    $r = qaImp()->analyze(qaCsv([$ok, '', '2,Prueba Dos,6671000002,,,25/03/2025 14:02:11,CSV,1', '', '', '']));
    expect($r->accepted)->toBe(2)->and($r->rejected)->toBe([]);
});

it('fila solo con comas se rechaza como celular inválido (no truena)', function () use ($ok) {
    $r = qaImp()->analyze(qaCsv([$ok, ',,,,,,,']));
    expect($r->accepted)->toBe(1)->and($r->rejected[0]['reason'])->toBe('Celular inválido');
});

it('el número de fila reportado corresponde a la línea del archivo aunque haya filas vacías', function () use ($ok) {
    $r = qaImp()->analyze(qaCsv([$ok, '', '3,Prueba Tres,123,,,25/03/2025 14:02:11,CSV,1']));
    // Línea de datos 3 (línea 4 del archivo con encabezado)
    expect($r->rejected[0]['row'])->toBe(3);
});

it('xlsx subido en lugar de CSV se rechaza con InvalidArgumentException', function () {
    $path = tempnam(sys_get_temp_dir(), 'qa').'.xlsx';
    Spatie\SimpleExcel\SimpleExcelWriter::create($path)->addRows([[
        'ID' => 1, 'Nombre completo' => 'Prueba Uno', 'Número de celular' => '6671000001', 'Correo' => '',
        'Usuario de red social' => '', 'Fecha de registro' => '25/03/2025 14:02:11', 'Origen' => 'CSV', 'Veces registrado' => 1,
    ]])->close();
    expect(fn () => qaImp()->analyze($path))->toThrow(InvalidArgumentException::class);
});

// ---------- Fechas ----------

it('fecha con día y hora de 1 dígito', function () {
    $r = qaImp()->analyze(qaCsv(['1,Prueba Uno,6671000001,,,5/4/2025 9:05:07,CSV,1']));
    expect($r->rows[0]['registered_at']->format('Y-m-d H:i:s'))->toBe('2025-04-05 09:05:07');
});

it('fecha sin segundos se interpreta (fallback j/n/Y G:i)', function () {
    $r = qaImp()->analyze(qaCsv(['1,Prueba Uno,6671000001,,,25/03/2025 14:02,CSV,1']));
    expect($r->rows[0]['registered_at']->format('Y-m-d H:i'))->toBe('2025-03-25 14:02');
});

it('fecha con AM/PM se interpreta o se rechaza SOLO esa fila', function () use ($ok) {
    $r = qaImp()->analyze(qaCsv([$ok, '2,Prueba Dos,6671000002,,,25/03/2025 02:02:11 p. m.,CSV,1']));
    expect($r->accepted + count($r->rejected))->toBe(2)->and($r->accepted)->toBeGreaterThanOrEqual(1);
});

it('fecha basura rechaza solo esa fila, no todo el archivo', function () use ($ok) {
    $r = qaImp()->analyze(qaCsv([$ok, '2,Prueba Dos,6671000002,,,ayer en la tarde,CSV,1']));
    expect($r->accepted)->toBe(1)->and($r->rejected)->toHaveCount(1);
});

it('fecha vacía no debería convertirse silenciosamente en "ahora"', function () {
    $r = qaImp()->analyze(qaCsv(['1,Prueba Uno,6671000001,,,,CSV,1']));
    $ok = $r->rejected !== [] || ! $r->rows[0]['registered_at']->isToday();
    expect($ok)->toBeTrue();
});

it('fecha imposible 31/02/2025 no debería desbordarse a marzo', function () {
    $r = qaImp()->analyze(qaCsv(['1,Prueba Uno,6671000001,,,31/02/2025 10:00:00,CSV,1']));
    $ok = $r->rejected !== [] || $r->rows[0]['registered_at']->format('m') === '02';
    expect($ok)->toBeTrue();
});

it('fecha ISO aaaa-mm-dd hh:mm:ss', function () {
    $r = qaImp()->analyze(qaCsv(['1,Prueba Uno,6671000001,,,2025-11-26 10:00:00,Excel,1']));
    expect($r->rows[0]['registered_at']->format('Y-m-d H:i:s'))->toBe('2025-11-26 10:00:00');
});

// ---------- Origen ----------

it('Origen con mayúsculas/minúsculas o espacios se mapea al evento', function () {
    $e1 = Event::factory()->closed()->create();
    $e2 = Event::factory()->closed()->create();
    $p = qaCsv([
        '1,Prueba Uno,6671000001,,,25/03/2025 14:02:11,csv,1',
        '2,Prueba Dos,6671000002,,,25/03/2025 14:02:11, Ambos ,1',
        '3,Prueba Tres,6671000003,,,25/03/2025 14:02:11,EXCEL,1',
    ]);
    qaImp()->commit(qaImp()->analyze($p), $e1, $e2);
    expect($e1->tickets()->count())->toBe(2)->and($e2->tickets()->count())->toBe(2);
});

it('Origen desconocido debería reportarse como rechazo/advertencia en analyze', function () {
    $r = qaImp()->analyze(qaCsv(['1,Prueba Uno,6671000001,,,25/03/2025 14:02:11,Formulario,1']));
    expect($r->rejected)->not->toBe([]);
});

// ---------- Teléfonos ----------

it('normaliza celulares con +52, 044, 521, espacios y guiones', function (string $raw) {
    $r = qaImp()->analyze(qaCsv(["1,Prueba Uno,\"$raw\",,,25/03/2025 14:02:11,CSV,1"]));
    expect($r->rows[0]['phone'] ?? null)->toBe('+526671000001');
})->with(['+52 667 100 0001', '+52 1 667 100 0001', '044 667 100 0001', '(667) 100-0001', '667.100.0001', ' 6671000001 ', '526671000001']);

it('rechaza celulares que empiezan con 0 o 1, cortos, largos o de otro país', function (string $raw) {
    $r = qaImp()->analyze(qaCsv(["1,Prueba Uno,\"$raw\",,,25/03/2025 14:02:11,CSV,1"]));
    expect($r->accepted)->toBe(0)->and($r->rejected[0]['reason'])->toBe('Celular inválido');
})->with(['0671000001', '1671000001', '667100000', '66710000011', '+1 667 100 0001', 'sin numero', '']);

it('celulares duplicados en el mismo archivo crean una sola persona y un ticket por evento', function () {
    $e1 = Event::factory()->closed()->create();
    $e2 = Event::factory()->closed()->create();
    $p = qaCsv([
        '1,Prueba Uno,6671000001,uno@ejemplo.mx,,25/03/2025 14:02:11,CSV,1',
        '2,PRUEBA UNO,+52 667 100 0001,,,26/03/2025 14:02:11,CSV,1',
        '3,prueba uno,044 667 100 0001,,,27/03/2025 14:02:11,Excel,1',
    ]);
    $r = qaImp()->commit(qaImp()->analyze($p), $e1, $e2);
    expect(Person::count())->toBe(1)
        ->and($e1->tickets()->count())->toBe(1)
        ->and($e2->tickets()->count())->toBe(1)
        ->and($r->created)->toBe(1);
});

it('duplicados dentro del archivo no deberían contarse como "ya existían"', function () {
    $p = qaCsv([
        '1,Prueba Uno,6671000001,,,25/03/2025 14:02:11,CSV,1',
        '2,Prueba Uno,6671000001,,,26/03/2025 14:02:11,CSV,1',
    ]);
    $r = qaImp()->commit(qaImp()->analyze($p), null, null);
    expect($r->updated)->toBe(0);
});

it('correo compartido por varios celulares crea personas distintas con el mismo correo', function () {
    $p = qaCsv([
        '1,Prueba Uno,6671000001, Familia@Ejemplo.MX ,,25/03/2025 14:02:11,CSV,1',
        '2,Prueba Dos,6671000002,familia@ejemplo.mx,,25/03/2025 14:02:11,CSV,1',
    ]);
    qaImp()->commit(qaImp()->analyze($p), null, null);
    expect(Person::where('email', 'familia@ejemplo.mx')->count())->toBe(2);
});

// ---------- Red social / nombres ----------

it('red social: variantes de URL', function (string $raw, ?string $expected) {
    $r = qaImp()->analyze(qaCsv(["1,Prueba Uno,6671000001,,\"$raw\",25/03/2025 14:02:11,CSV,1"]));
    expect($r->rows[0]['social'])->toBe($expected);
})->with([
    ['https://www.instagram.com/prueba.uno/?hl=es', 'prueba.uno'],
    ['instagram.com/prueba.uno', 'prueba.uno'],
    ['https://www.facebook.com/profile.php?id=100000000000001', 'profile.php?id=100000000000001'],
    ['@@prueba', 'prueba'],
    ['   ', null],
]);

it('persona creada conserva la fecha original de registro', function () {
    qaImp()->commit(qaImp()->analyze(qaCsv(['1,Prueba Uno,6671000001,,,25/03/2025 14:02:11,CSV,1'])), null, null);
    expect(Person::first()->created_at->format('Y-m-d'))->toBe('2025-03-25');
});

// ---------- Idempotencia ----------

it('reimportar 3 veces no duplica tickets ni consentimientos', function () {
    $e1 = Event::factory()->closed()->create();
    $e2 = Event::factory()->closed()->create();
    $p = qaCsv([
        '1,Prueba Uno,6671000001,,,25/03/2025 14:02:11,Ambos,1',
        '2,Prueba Dos,6671000002,,,25/03/2025 14:02:11,Excel,1',
    ]);
    foreach (range(1, 3) as $_) {
        $r = qaImp()->commit(qaImp()->analyze($p), $e1, $e2);
    }
    expect(Person::count())->toBe(2)->and(Ticket::count())->toBe(3)
        ->and(App\Models\ConsentLog::count())->toBe(3)
        ->and($r->created)->toBe(0)->and($r->updated)->toBe(2);
});

it('reimportar con evento antes omitido agrega solo los tickets faltantes', function () {
    $e1 = Event::factory()->closed()->create();
    $e2 = Event::factory()->closed()->create();
    $p = qaCsv(['1,Prueba Uno,6671000001,,,25/03/2025 14:02:11,Ambos,1']);
    qaImp()->commit(qaImp()->analyze($p), $e1, null);
    qaImp()->commit(qaImp()->analyze($p), $e1, $e2);
    expect($e1->tickets()->count())->toBe(1)->and($e2->tickets()->count())->toBe(1);
});

it('fecha con cero inicial en día y hora (05/04/2025 09:10:00)', function () {
    $r = qaImp()->analyze(qaCsv(['1,Prueba Uno,6671000001,,,05/04/2025 09:10:00,CSV,1']));
    expect($r->rows[0]['registered_at']->format('Y-m-d H:i:s'))->toBe('2025-04-05 09:10:00');
});

it('el error de fecha llega a la página como rechazo de su fila, en español', function () {
    $r = qaImp()->analyze(qaCsv(['1,Prueba Uno,6671000001,,,25 de marzo,CSV,1']));
    expect($r->rejected[0]['row'])->toBe(1)
        ->and($r->rejected[0]['reason'])->toContain('Fecha de registro no reconocida');
});
