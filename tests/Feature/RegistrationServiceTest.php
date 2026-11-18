<?php

use App\Domain\Registration\RegistrationData;
use App\Domain\Registration\RegistrationService;
use App\Models\BlockedAttempt;
use App\Models\ConsentLog;
use App\Models\Event;
use App\Models\Person;
use App\Models\Sponsor;
use App\Models\Station;
use App\Models\Ticket;
use Illuminate\Validation\ValidationException;

function nrgyEvent(array $attrs = []): Event
{
    $station = Station::factory()->create(['folio_prefix' => 'NRGY']);

    return Event::factory()->for($station)->create(array_merge(['duplicate_rule' => 'per_event'], $attrs));
}

function service(): RegistrationService
{
    return app(RegistrationService::class);
}

it('crea persona, boleto con folio de la estación y log de privacidad', function () {
    $e = nrgyEvent();
    $r = service()->register($e, RegistrationData::fake(['phone' => '+526671234567', 'fullName' => 'Ana Ruiz']));

    expect($r->status)->toBe('created')
        ->and($r->ticket->folio)->toStartWith('NRGY-')
        ->and($r->ticket->dedupe_key)->toBe('+526671234567')
        ->and($r->ticket->full_name)->toBe('Ana Ruiz')
        ->and(Person::where('phone', '+526671234567')->first()->full_name)->toBe('Ana Ruiz')
        ->and(ConsentLog::where('type', 'privacy')->where('channel', 'web')->count())->toBe(1);
});

it('bloquea el segundo registro del mismo celular y guarda el intento', function () {
    $e = nrgyEvent();
    $first = service()->register($e, RegistrationData::fake(['phone' => '+526671234567']));
    $second = service()->register($e, RegistrationData::fake(['phone' => '+526671234567']));

    expect($second->status)->toBe('duplicate')
        ->and($second->ticket)->toBeNull()
        ->and($second->maskedExistingFolio)->toBe(\App\Support\Masker::folio($first->ticket->folio))
        ->and(Ticket::count())->toBe(1)
        ->and(BlockedAttempt::where('event_id', $e->id)->count())->toBe(1);
});

it('permite repetir celular cuando la regla está en off', function () {
    $e = nrgyEvent(['duplicate_rule' => 'off']);
    service()->register($e, RegistrationData::fake(['phone' => '+526671234567']));
    $r = service()->register($e, RegistrationData::fake(['phone' => '+526671234567']));

    expect($r->status)->toBe('created')->and(Ticket::count())->toBe(2)
        ->and(Ticket::whereNotNull('dedupe_key')->count())->toBe(0);
});

it('con per_sponsor la llave incluye el patrocinador', function () {
    $e = nrgyEvent(['duplicate_rule' => 'per_sponsor']);
    [$a, $b] = Sponsor::factory()->count(2)->create();

    expect(service()->register($e, RegistrationData::fake(['sponsorId' => $a->id]))->status)->toBe('created');
    expect(service()->register($e, RegistrationData::fake(['sponsorId' => $b->id]))->status)->toBe('created');
    expect(service()->register($e, RegistrationData::fake(['sponsorId' => $a->id]))->status)->toBe('duplicate');
});

it('convierte una violación de unicidad concurrente en duplicate', function () {
    $e = nrgyEvent();
    $person = Person::factory()->create(['phone' => '+526679998877']);

    // Simula que otra petición insertó el mismo boleto justo antes que nosotros.
    Ticket::creating(function (Ticket $t) use ($e, $person) {
        if ($t->dedupe_key === '+526679998877' && Ticket::where('event_id', $e->id)->count() === 0) {
            Ticket::withoutEvents(fn () => Ticket::factory()->for($e)->for($person)->create(['dedupe_key' => '+526679998877', 'uuid' => (string) Illuminate\Support\Str::uuid()]));
        }
    });

    $r = service()->register($e, RegistrationData::fake(['phone' => '+526679998877']));

    expect($r->status)->toBe('duplicate')->and(Ticket::count())->toBe(1);
});

it('rechaza sin aviso de privacidad', function () {
    service()->register(nrgyEvent(), RegistrationData::fake(['privacyAccepted' => false]));
})->throws(ValidationException::class);

it('no sobrescribe nombre ni correo de una persona existente desde la web', function () {
    Person::factory()->create(['phone' => '+526671234567', 'full_name' => 'Ana Ruiz', 'email' => 'ana@ejemplo.mx']);
    $r = service()->register(nrgyEvent(), RegistrationData::fake([
        'phone' => '+526671234567', 'fullName' => 'Otro Nombre', 'email' => 'otro@ejemplo.mx',
    ]));

    $p = Person::where('phone', '+526671234567')->first();
    expect($p->full_name)->toBe('Ana Ruiz')->and($p->email)->toBe('ana@ejemplo.mx')
        ->and($r->ticket->full_name)->toBe('Otro Nombre')->and($r->ticket->email)->toBe('otro@ejemplo.mx');
});

it('usa los datos guardados de la persona cuando el registro no los trae', function () {
    Person::factory()->create(['phone' => '+526671234567', 'full_name' => 'Ana Ruiz', 'email' => 'ana@ejemplo.mx']);
    $r = service()->register(nrgyEvent(), RegistrationData::fake(['phone' => '+526671234567', 'fullName' => null, 'email' => null]));

    expect($r->ticket->full_name)->toBe('Ana Ruiz')->and($r->ticket->email)->toBe('ana@ejemplo.mx');
});

it('llena datos vacíos de la persona', function () {
    Person::factory()->create(['phone' => '+526671234567', 'full_name' => 'Ana Ruiz', 'email' => null]);
    service()->register(nrgyEvent(), RegistrationData::fake(['phone' => '+526671234567', 'email' => 'Ana@Ejemplo.MX ']));

    expect(Person::where('phone', '+526671234567')->first()->email)->toBe('ana@ejemplo.mx');
});

it('exige nombre cuando la persona es nueva', function () {
    service()->register(nrgyEvent(), RegistrationData::fake(['phone' => '+526670000001', 'fullName' => null]));
})->throws(ValidationException::class);

it('registra promo_in solo si se marcó', function () {
    $e = nrgyEvent();
    service()->register($e, RegistrationData::fake(['phone' => '+526670000001', 'promoConsent' => false]));
    service()->register($e, RegistrationData::fake(['phone' => '+526670000002', 'promoConsent' => true]));

    expect(Person::where('phone', '+526670000001')->first()->promo_consent)->toBeFalse()
        ->and(Person::where('phone', '+526670000002')->first()->promo_consent)->toBeTrue()
        ->and(ConsentLog::where('type', 'promo_in')->count())->toBe(1);
});

it('solo guarda respuestas de preguntas vigentes del evento', function () {
    $e = nrgyEvent();
    $e->allQuestions()->create(['key' => 'red_social', 'label' => 'Red social', 'type' => 'short_text', 'sort' => 1]);
    $e->allQuestions()->create(['key' => 'vieja', 'label' => 'Vieja', 'type' => 'short_text', 'sort' => 2, 'archived_at' => now()]);

    $r = service()->register($e, RegistrationData::fake(['answers' => ['red_social' => 'ana', 'vieja' => 'x', 'hack' => 'y']]));

    expect($r->ticket->answers)->toBe(['red_social' => 'ana']);
});

it('reintenta la transacción ante bloqueos de MySQL', function () {
    $src = file_get_contents(app_path('Domain/Registration/RegistrationService.php'));

    // Un deadlock (1213) entre dos altas simultáneas de un celular nuevo debe reintentarse, no devolver 500.
    expect($src)->toMatch('/DB::transaction\(function \(\) use \(.*\) \{.*\}, self::TRANSACTION_ATTEMPTS\)/s');
});
