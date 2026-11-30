<?php

use App\Domain\Registration\WhatsAppLink;
use App\Models\Event;
use App\Models\Station;
use App\Models\Ticket;

uses(Tests\TestCase::class, Illuminate\Foundation\Testing\RefreshDatabase::class);

it('arma el enlace con el número de la estación y la plantilla por defecto', function () {
    $station = Station::factory()->create(['whatsapp_number' => '+526671112233']);
    $event = Event::factory()->for($station)->create(['name' => 'Rock Legends', 'whatsapp_number' => null]);
    $ticket = Ticket::factory()->for($event)->create(['full_name' => 'Ana & Luis #1', 'folio' => 'NRGY-7K4M-29QX']);

    $url = WhatsAppLink::for($ticket);

    expect($url)->toStartWith('https://wa.me/526671112233?text=');
    expect(rawurldecode(substr($url, strpos($url, '=') + 1)))
        ->toBe('Hola soy Ana & Luis #1, he adquirido mi acceso al evento Rock Legends con Folio: NRGY-7K4M-29QX.');
});

it('prefiere el número y la plantilla del evento', function () {
    $event = Event::factory()->create([
        'name' => 'Rock Legends', 'whatsapp_number' => '+526674445566',
        'whatsapp_template' => '{folio} - {nombre_evento} - {fecha}', 'event_date' => '2027-01-23 20:00',
    ]);
    $ticket = Ticket::factory()->for($event)->create(['folio' => 'NRGY-AAAA-BBBB']);

    $url = WhatsAppLink::for($ticket);

    expect($url)->toStartWith('https://wa.me/526674445566?text=')
        ->and(rawurldecode(substr($url, strpos($url, '=') + 1)))->toBe('NRGY-AAAA-BBBB - Rock Legends - 23/01/2027');
});

it('devuelve null sin número configurado', function () {
    $station = Station::factory()->create(['whatsapp_number' => null]);
    $ticket = Ticket::factory()->for(Event::factory()->for($station)->state(['whatsapp_number' => null]))->create();

    expect(WhatsAppLink::for($ticket))->toBeNull();
});
