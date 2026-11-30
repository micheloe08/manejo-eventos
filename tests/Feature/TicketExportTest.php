<?php

use App\Domain\Registration\TicketExport;
use App\Models\Event;
use App\Models\Person;
use App\Models\Sponsor;
use App\Models\Ticket;
use Spatie\SimpleExcel\SimpleExcelReader;

function exportRows(Event $e): array
{
    $res = TicketExport::stream($e);
    ob_start();
    $res->sendContent();
    $bin = ob_get_clean();
    $path = tempnam(sys_get_temp_dir(), 'exp').'.xlsx';
    file_put_contents($path, $bin);

    return SimpleExcelReader::create($path)->noHeaderRow()->getRows()->all();
}

it('exporta columnas dinámicas incluyendo preguntas archivadas', function () {
    $e = Event::factory()->create();
    $e->allQuestions()->create(['key' => 'red_social', 'label' => 'Red social', 'type' => 'short_text', 'sort' => 1]);
    $e->allQuestions()->create(['key' => 'vieja', 'label' => 'Pregunta vieja', 'type' => 'short_text', 'sort' => 2, 'archived_at' => now()]);
    $p = Person::factory()->create(['phone' => '+526671234567']);
    Ticket::factory()->for($e)->for($p)->for(Sponsor::factory()->state(['name' => 'Tienda X']))->create([
        'folio' => 'NRGY-AAAA-BBBB', 'full_name' => 'Ana Ruiz', 'answers' => ['red_social' => 'ana', 'vieja' => 'x'],
    ]);

    $rows = exportRows($e);

    expect($rows[0])->toBe(['Folio', 'Fecha de registro', 'Nombre', 'Celular', 'Correo', 'Patrocinador', 'Origen', 'Promociones', 'Clic WhatsApp', 'Red social', 'Pregunta vieja']);
    expect($rows[1][0])->toBe('NRGY-AAAA-BBBB')
        ->and($rows[1][3])->toBe('6671234567')
        ->and($rows[1][5])->toBe('Tienda X')
        ->and(array_slice($rows[1], -2))->toBe(['ana', 'x']);
});

it('deja vacía la celda de una pregunta sin respuesta y une opciones múltiples', function () {
    $e = Event::factory()->create();
    $e->allQuestions()->create(['key' => 'bandas', 'label' => 'Bandas', 'type' => 'multi_choice', 'options' => ['AC/DC', 'Bon Jovi'], 'sort' => 1]);
    $e->allQuestions()->create(['key' => 'nueva', 'label' => 'Nueva', 'type' => 'short_text', 'required' => true, 'sort' => 2]);
    Ticket::factory()->for($e)->create(['answers' => ['bandas' => ['AC/DC', 'Bon Jovi']]]);

    $row = exportRows($e)[1];

    expect(array_slice($row, -2))->toBe(['AC/DC, Bon Jovi', '']);
});

it('protege contra fórmulas en celdas', function () {
    $e = Event::factory()->create();
    Ticket::factory()->for($e)->create(['full_name' => '=HYPERLINK("http://x")']);

    expect(exportRows($e)[1][2])->toBe("'=HYPERLINK(\"http://x\")");
});

it('no agrega apóstrofo a valores que empiezan con + - @', function (string $name) {
    $e = Event::factory()->create();
    Ticket::factory()->for($e)->create(['full_name' => $name]);

    expect(exportRows($e)[1][2])->toBe($name);
})->with(['-5', '+52 667 100 0001', '@prueba', '-Prueba Uno']);

it('ninguna celda se escribe como fórmula', function () {
    $e = Event::factory()->create();
    foreach (['=1+1', '+1+1', '@SUM(A1)'] as $name) {
        Ticket::factory()->for($e)->create(['full_name' => $name]);
    }
    $res = TicketExport::stream($e);
    $zip = new ZipArchive;
    $zip->open($res->getFile()->getPathname());
    $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
    $zip->close();
    @unlink($res->getFile()->getPathname());

    expect($sheet)->not->toContain('<f>');
});

it('recorta textos de más de 32,767 caracteres', function () {
    $e = Event::factory()->create();
    $e->allQuestions()->create(['key' => 'larga', 'label' => 'Larga', 'type' => 'long_text', 'sort' => 1]);
    Ticket::factory()->for($e)->create(['answers' => ['larga' => str_repeat('a', 40000)]]);

    $cell = exportRows($e)[1][9];
    expect(mb_strlen($cell))->toBe(32767)->and(mb_substr($cell, -1))->toBe('…');
});

it('exporta respuestas booleanas como Sí o No sin importar cómo se guardaron', function (mixed $stored, string $expected) {
    $e = Event::factory()->create();
    $e->allQuestions()->create(['key' => 'mayor', 'label' => '¿Mayor de edad?', 'type' => 'boolean', 'sort' => 1]);
    Ticket::factory()->for($e)->create(['answers' => ['mayor' => $stored]]);

    expect(exportRows($e)[1][9])->toBe($expected);
})->with([[true, 'Sí'], [false, 'No'], ['1', 'Sí'], ['0', 'No'], [1, 'Sí'], [0, 'No'], ['true', 'Sí'], ['false', 'No']]);

it('borra el archivo después de enviarlo', function () {
    $e = Event::factory()->create();
    $res = TicketExport::stream($e);
    $file = $res->getFile()->getPathname();
    ob_start();
    $res->sendContent();
    ob_end_clean();

    expect(file_exists($file))->toBeFalse();
});

it('borra exportaciones viejas olvidadas', function () {
    $dir = storage_path('app/private/exports');
    @mkdir($dir, 0775, true);
    $old = $dir.'/olvidado-de-prueba.xlsx';
    file_put_contents($old, 'x');
    touch($old, time() - 7200);

    $res = TicketExport::stream(Event::factory()->create());
    @unlink($res->getFile()->getPathname());

    expect(file_exists($old))->toBeFalse();
});

it('el nombre de archivo nunca empieza con guion', function () {
    $res = TicketExport::stream(Event::factory()->create(['name' => '🎸🤘']));
    @unlink($res->getFile()->getPathname());

    expect($res->headers->get('content-disposition'))->not->toContain('filename=-registros.xlsx');
});
