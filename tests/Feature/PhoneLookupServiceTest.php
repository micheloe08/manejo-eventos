<?php

use App\Domain\Registration\PhoneLookupService;
use App\Models\Event;
use App\Models\Person;
use App\Models\Station;
use App\Models\Ticket;

it('devuelve new para un celular desconocido', function () {
    $r = app(PhoneLookupService::class)->lookup(Event::factory()->create(), '+526671234567');

    expect($r->status)->toBe('new')->and($r->maskedName)->toBeNull();
});

it('reconoce a la persona sin exponer datos completos', function () {
    Person::factory()->create(['phone' => '+526671234567', 'full_name' => 'Juan Carlos Pérez', 'email' => 'juanito@gmail.com']);
    $r = app(PhoneLookupService::class)->lookup(Event::factory()->create(), '+526671234567');

    expect($r->status)->toBe('known')
        ->and($r->maskedName)->toBe('Juan C.')
        ->and($r->toArray())->not->toHaveKey('maskedEmail');

    // Sin verificación por código, la búsqueda no revela nada del correo.
    $json = json_encode($r->toArray(), JSON_UNESCAPED_UNICODE);
    expect($json)->not->toContain('gmail')->not->toContain('Pérez')->not->toContain('juanito')->not->toContain('6671234567');
});

it('detecta ya registrado en el evento con folio enmascarado', function () {
    $e = Event::factory()->for(Station::factory()->state(['folio_prefix' => 'NRGY']))->create();
    $p = Person::factory()->create(['phone' => '+526671234567']);
    Ticket::factory()->for($e)->for($p)->create(['folio' => 'NRGY-7K4M-29QX', 'dedupe_key' => '+526671234567']);

    $r = app(PhoneLookupService::class)->lookup($e, '+526671234567');

    expect($r->status)->toBe('already_registered')->and($r->maskedFolio)->toBe('NRGY-••••-••QX');
});

it('no marca ya registrado si la regla del evento está en off', function () {
    $e = Event::factory()->create(['duplicate_rule' => 'off']);
    $p = Person::factory()->create(['phone' => '+526671234567']);
    Ticket::factory()->for($e)->for($p)->create();

    expect(app(PhoneLookupService::class)->lookup($e, '+526671234567')->status)->toBe('known');
});
