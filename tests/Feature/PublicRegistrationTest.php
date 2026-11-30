<?php

use App\Models\Event;
use App\Models\Person;
use App\Models\Station;
use App\Models\Ticket;
use Inertia\Testing\AssertableInertia as Assert;

function openEvent(array $attrs = []): Event
{
    return Event::factory()
        ->for(Station::factory()->state(['folio_prefix' => 'NRGY', 'whatsapp_number' => '+526671112233']))
        ->create(array_merge(['slug' => 'rock-legends', 'name' => 'Rock Legends'], $attrs));
}

function validPayload(array $overrides = []): array
{
    return array_merge([
        'phone' => '667 123 4567',
        'full_name' => 'Ana Ruiz',
        'email' => 'ana@ejemplo.mx',
        'answers' => [],
        'privacy' => true,
        'promo' => false,
        'website' => '',
    ], $overrides);
}

it('muestra el evento abierto en el inicio', function () {
    openEvent();

    $this->get('/')->assertOk()->assertInertia(fn (Assert $p) => $p
        ->component('event/show')
        ->where('event.slug', 'rock-legends')
        ->where('event.state', 'open')
        ->has('station.colorPrimary')
        ->has('questions'));
});

it('sin evento abierto muestra el próximo como Próximamente', function () {
    openEvent(['registration_opens_at' => now()->addDays(5), 'registration_closes_at' => now()->addMonth()]);

    $this->get('/')->assertInertia(fn (Assert $p) => $p->component('event/show')->where('event.state', 'upcoming'));
});

it('muestra empty si no hay eventos publicados abiertos ni próximos', function () {
    openEvent(['is_published' => false]);

    $this->get('/')->assertInertia(fn (Assert $p) => $p->component('event/empty'));
});

it('no muestra un evento en borrador por su URL', function () {
    openEvent(['is_published' => false]);

    $this->get('/e/rock-legends')->assertNotFound();
});

it('rechaza el registro fuera del periodo aunque se envíe directo', function () {
    openEvent(['registration_opens_at' => now()->addDays(5), 'registration_closes_at' => now()->addMonth()]);

    $this->post('/e/rock-legends/registro', validPayload())->assertSessionHasErrors(['form' => 'Próximamente']);
    Event::factory()->closed()->create(['slug' => 'cerrado']);
    $this->post('/e/cerrado/registro', validPayload())->assertSessionHasErrors(['form' => 'Registro cerrado']);

    expect(Ticket::count())->toBe(0);
});

it('registra y redirige a la confirmación con folio y enlace de WhatsApp', function () {
    openEvent();

    $res = $this->post('/e/rock-legends/registro', validPayload());
    $ticket = Ticket::first();

    $res->assertRedirect("/e/rock-legends/boleto/{$ticket->uuid}");
    $this->get("/e/rock-legends/boleto/{$ticket->uuid}")->assertInertia(fn (Assert $p) => $p
        ->component('event/confirmation')
        ->where('ticket.folio', $ticket->folio)
        ->where('ticket.fullName', 'Ana Ruiz')
        ->where('whatsappUrl', fn ($url) => str_starts_with($url, 'https://wa.me/526671112233?text=')));
    expect($ticket->person->phone)->toBe('+526671234567')->and($ticket->ip)->not->toBeNull();
});

it('responde duplicado con el mensaje exacto', function () {
    openEvent();
    $this->post('/e/rock-legends/registro', validPayload());

    $this->post('/e/rock-legends/registro', validPayload(['phone' => '+52 667 123 4567']))
        ->assertSessionHasErrors(['phone' => 'Este número ya está registrado en este evento']);
    expect(Ticket::count())->toBe(1);
});

it('valida el celular', function () {
    openEvent();

    $this->post('/e/rock-legends/registro', validPayload(['phone' => '667123456']))
        ->assertSessionHasErrors(['phone' => 'Ingresa un celular de 10 dígitos']);
});

it('exige el aviso de privacidad', function () {
    openEvent();

    $this->post('/e/rock-legends/registro', validPayload(['privacy' => false]))->assertSessionHasErrors('privacy');
});

it('exige preguntas obligatorias y acepta opcionales vacías', function () {
    $e = openEvent();
    $e->allQuestions()->create(['key' => 'precio', 'label' => 'Tu precio', 'type' => 'currency', 'required' => true, 'sort' => 1]);
    $e->allQuestions()->create(['key' => 'red_social', 'label' => 'Red social', 'type' => 'short_text', 'required' => false, 'sort' => 2]);

    $this->post('/e/rock-legends/registro', validPayload())->assertSessionHasErrors('answers.precio');
    $this->post('/e/rock-legends/registro', validPayload(['answers' => ['precio' => '1500.50']]))->assertRedirect();
    expect(Ticket::first()->answers)->toBe(['precio' => '1500.50']);
});

it('valida opciones de opción única', function () {
    $e = openEvent();
    $e->allQuestions()->create(['key' => 'banda', 'label' => 'Banda', 'type' => 'single_choice', 'required' => true, 'options' => ['AC/DC', 'Bon Jovi'], 'sort' => 1]);

    $this->post('/e/rock-legends/registro', validPayload(['answers' => ['banda' => 'Queen']]))->assertSessionHasErrors('answers.banda');
});

it('permite registro de persona conocida sin reescribir nombre', function () {
    openEvent();
    Person::factory()->create(['phone' => '+526671234567', 'full_name' => 'Ana Ruiz']);

    $this->post('/e/rock-legends/registro', validPayload(['full_name' => null, 'email' => null]))->assertRedirect();
    expect(Ticket::first()->full_name)->toBe('Ana Ruiz');
});

it('descarta envíos con el campo trampa lleno', function () {
    openEvent();

    $this->post('/e/rock-legends/registro', validPayload(['website' => 'http://spam']))->assertSessionHasErrors('form');
    expect(Ticket::count())->toBe(0);
});

it('busca por celular y no filtra datos', function () {
    openEvent();
    Person::factory()->create(['phone' => '+526671234567', 'full_name' => 'Juan Carlos Pérez', 'email' => 'juanito@gmail.com']);

    $res = $this->postJson('/e/rock-legends/buscar', ['phone' => '(667) 123-45-67'])->assertOk()
        ->assertJson(['status' => 'known', 'maskedName' => 'Juan C.']);

    expect($res->getContent())->not->toContain('Pérez')->not->toContain('juanito')->not->toContain('6671234567');
});

it('la búsqueda rechaza celulares inválidos', function () {
    openEvent();

    $this->postJson('/e/rock-legends/buscar', ['phone' => '123'])->assertStatus(422);
});

it('la búsqueda rechaza un celular enviado como lista sin error 500', function () {
    openEvent();

    $this->postJson('/e/rock-legends/buscar', ['phone' => ['6671234567']])->assertStatus(422);
});

it('limita la búsqueda a 20 por minuto', function () {
    openEvent();

    foreach (range(1, 20) as $i) {
        $this->postJson('/e/rock-legends/buscar', ['phone' => '6671234567'])->assertOk();
    }
    $this->postJson('/e/rock-legends/buscar', ['phone' => '6671234567'])->assertStatus(429);
});

it('registra el clic de WhatsApp una sola vez', function () {
    openEvent();
    $this->post('/e/rock-legends/registro', validPayload());
    $ticket = Ticket::first();

    $this->post("/boleto/{$ticket->uuid}/whatsapp")->assertNoContent();
    $first = $ticket->fresh()->whatsapp_clicked_at;
    $this->travel(5)->minutes();
    $this->post("/boleto/{$ticket->uuid}/whatsapp")->assertNoContent();

    expect($first)->not->toBeNull()->and($ticket->fresh()->whatsapp_clicked_at->equalTo($first))->toBeTrue();
});

it('la página pública no expone la ruta del panel', function () {
    openEvent();

    expect($this->get('/')->getContent())->not->toContain(config('registro.panel_path'));
});

it('con "Sí, soy yo" la confirmación y el WhatsApp muestran el nombre enmascarado', function () {
    openEvent();
    Person::factory()->create(['phone' => '+526671234567', 'full_name' => 'Ana Ruiz Secreta']);

    $this->post('/e/rock-legends/registro', validPayload(['full_name' => null, 'email' => null]));
    $ticket = Ticket::first();

    // Otra sesión (quien tenga el enlace) tampoco ve el nombre completo.
    $res = $this->get("/e/rock-legends/boleto/{$ticket->uuid}");
    $res->assertInertia(fn (Assert $p) => $p
        ->where('ticket.fullName', 'Ana R.')
        ->where('whatsappUrl', fn ($url) => ! str_contains(rawurldecode($url), 'Secreta')));
    expect($res->getContent())->not->toContain('Secreta');

    $this->flushSession();
    $this->get("/e/rock-legends/boleto/{$ticket->uuid}")->assertInertia(fn (Assert $p) => $p->where('ticket.fullName', 'Ana R.'));
});

it('si la persona escribió su nombre en esta sesión, la confirmación lo muestra completo', function () {
    openEvent();
    $this->post('/e/rock-legends/registro', validPayload(['full_name' => 'Ana Ruiz']));
    $ticket = Ticket::first();

    $this->get("/e/rock-legends/boleto/{$ticket->uuid}")->assertInertia(fn (Assert $p) => $p->where('ticket.fullName', 'Ana Ruiz'));

    $this->flushSession();
    $this->get("/e/rock-legends/boleto/{$ticket->uuid}")->assertInertia(fn (Assert $p) => $p->where('ticket.fullName', 'Ana R.'));
});
