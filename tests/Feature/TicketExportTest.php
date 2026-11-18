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
