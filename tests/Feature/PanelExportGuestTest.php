<?php

use App\Models\Event;

it('un invitado recibe 404 en la exportación y no descubre el panel', function () {
    $event = Event::factory()->create();

    $res = $this->get(route('panel.tickets.export', $event))->assertNotFound();

    expect((string) $res->headers->get('Location'))->not->toContain(config('registro.panel_path').'/login')
        ->and($res->getContent())->not->toContain(config('registro.panel_path').'/login');
});

it('las páginas del panel siguen mandando al login a un invitado', function () {
    $this->get('/'.config('registro.panel_path'))->assertRedirect();
});
