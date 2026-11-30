<?php

uses(Tests\TestCase::class, Illuminate\Foundation\Testing\RefreshDatabase::class);

use App\Filament\Resources\Events\Pages\CreateEvent;
use App\Filament\Resources\Events\Pages\EditEvent;
use App\Filament\Resources\Stations\Pages\EditStation;
use App\Filament\Resources\EventTypes\Pages\EditEventType;
use App\Models\Event;
use App\Models\EventType;
use App\Models\Station;
use App\Models\Ticket;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;

use function Pest\Livewire\livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->actingAs(User::factory()->create(['role' => 'operator']));
    $this->station = Station::factory()->create();
    $this->type = EventType::factory()->create(['default_duplicate_rule' => 'per_event', 'default_questions' => []]);
});

function qaEventForm(array $o = []): array
{
    return array_merge([
        'station_id' => test()->station->id,
        'event_type_id' => test()->type->id,
        'name' => 'Evento QA',
        'slug' => 'evento-qa',
        'registration_opens_at' => '2027-02-01 00:00:00',
        'registration_closes_at' => '2027-02-28 23:59:00',
        'duplicate_rule' => 'per_event',
        'is_published' => true,
    ], $o);
}

function qaPublished(string $opens, string $closes, array $o = []): Event
{
    return Event::factory()->for(test()->station)->create(array_merge(
        ['is_published' => true, 'registration_opens_at' => $opens, 'registration_closes_at' => $closes], $o));
}

it('ventanas que se tocan exactamente (cierre A == apertura B) se rechazan como traslape', function () {
    qaPublished('2027-01-01 00:00:00', '2027-02-01 00:00:00');

    livewire(CreateEvent::class)->fillForm(qaEventForm())->call('create')->assertHasFormErrors(['is_published']);
});

it('ventanas contiguas con un minuto de separación se permiten', function () {
    qaPublished('2027-01-01 00:00:00', '2027-01-31 23:59:00');

    livewire(CreateEvent::class)->fillForm(qaEventForm())->call('create')->assertHasNoFormErrors();
});

it('una ventana que contiene completamente a otra publicada se rechaza', function () {
    qaPublished('2027-02-10 00:00:00', '2027-02-12 00:00:00');

    livewire(CreateEvent::class)->fillForm(qaEventForm())->call('create')->assertHasFormErrors(['is_published']);
});

it('un evento no publicado que traslapa no bloquea', function () {
    qaPublished('2027-02-10 00:00:00', '2027-02-12 00:00:00', ['is_published' => false]);

    livewire(CreateEvent::class)->fillForm(qaEventForm())->call('create')->assertHasNoFormErrors();
});

it('editar las fechas del evento publicado para que choquen con otro publicado se rechaza', function () {
    qaPublished('2027-03-01 00:00:00', '2027-03-31 00:00:00');
    $e = qaPublished('2027-01-01 00:00:00', '2027-01-31 00:00:00');

    livewire(EditEvent::class, ['record' => $e->getRouteKey()])
        ->fillForm(['registration_closes_at' => '2027-03-15 00:00:00'])
        ->call('save')->assertHasFormErrors(['is_published']);
});

it('despublicar un evento que traslapa siempre se permite', function () {
    qaPublished('2027-01-01 00:00:00', '2027-03-31 00:00:00');
    // creado directo en BD saltándose la regla (p. ej. datos viejos)
    $e = qaPublished('2027-02-01 00:00:00', '2027-02-28 00:00:00');

    livewire(EditEvent::class, ['record' => $e->getRouteKey()])
        ->fillForm(['is_published' => false])->call('save')->assertHasNoFormErrors();

    expect($e->fresh()->is_published)->toBeFalse();
});

it('cierre igual a apertura se rechaza', function () {
    livewire(CreateEvent::class)
        ->fillForm(qaEventForm(['registration_closes_at' => '2027-02-01 00:00:00']))
        ->call('create')->assertHasFormErrors(['registration_closes_at']);
});

it('WhatsApp inválido o extranjero se rechaza; formatos +52 / 521 se normalizan', function () {
    livewire(CreateEvent::class)->fillForm(qaEventForm(['is_published' => false, 'whatsapp_number' => '+1 555 123 4567']))
        ->call('create')->assertHasFormErrors(['whatsapp_number']);
    livewire(CreateEvent::class)->fillForm(qaEventForm(['is_published' => false, 'whatsapp_number' => '12345']))
        ->call('create')->assertHasFormErrors(['whatsapp_number']);
    livewire(CreateEvent::class)->fillForm(qaEventForm(['is_published' => false, 'whatsapp_number' => '+52 1 667 444 5566']))
        ->call('create')->assertHasNoFormErrors();

    expect(Event::where('slug', 'evento-qa')->first()->whatsapp_number)->toBe('+526674445566');
});

it('borrar el WhatsApp del evento lo deja en null (usa el de la estación)', function () {
    $e = qaPublished('2027-01-01 00:00:00', '2027-01-31 00:00:00', ['whatsapp_number' => '+526671112233']);

    livewire(EditEvent::class, ['record' => $e->getRouteKey()])->fillForm(['whatsapp_number' => ''])->call('save')->assertHasNoFormErrors();
    expect($e->fresh()->whatsapp_number)->toBeNull();
});

it('slug duplicado se rechaza', function () {
    qaPublished('2026-01-01 00:00:00', '2026-01-02 00:00:00', ['slug' => 'evento-qa']);

    livewire(CreateEvent::class)->fillForm(qaEventForm(['is_published' => false]))->call('create')->assertHasFormErrors(['slug']);
});

it('un tipo de evento con regla per_sponsor permite guardar el evento', function () {
    $t = EventType::factory()->create(['default_duplicate_rule' => 'per_sponsor', 'default_questions' => []]);

    livewire(CreateEvent::class)
        ->fillForm(qaEventForm(['is_published' => false, 'event_type_id' => $t->id, 'duplicate_rule' => null]))
        ->fillForm(['event_type_id' => $t->id])
        ->assertSchemaStateSet(['duplicate_rule' => 'per_sponsor'])
        ->call('create')->assertHasNoFormErrors();
});

it('editar un evento existente con regla per_sponsor no debe fallar al guardar', function () {
    $e = qaPublished('2027-01-01 00:00:00', '2027-01-31 00:00:00', ['duplicate_rule' => 'per_sponsor']);

    livewire(EditEvent::class, ['record' => $e->getRouteKey()])->fillForm(['name' => 'Renombrado'])->call('save')->assertHasNoFormErrors();
    expect($e->fresh()->duplicate_rule->value)->toBe('per_sponsor');
});

it('borrar un evento con boletos no debe tirar error 500 (FK) ni borrar registros', function () {
    $e = qaPublished('2027-01-01 00:00:00', '2027-01-31 00:00:00');
    Ticket::factory()->for($e)->create();

    $thrown = null;
    try {
        livewire(EditEvent::class, ['record' => $e->getRouteKey()])->callAction(DeleteAction::class);
    } catch (\Throwable $ex) {
        $thrown = $ex;
    }

    expect($thrown)->toBeNull('Lanzó '.($thrown ? get_class($thrown).': '.mb_substr($thrown->getMessage(), 0, 120) : ''))
        ->and(Event::find($e->id))->not->toBeNull();
});

it('admin: borrar una estación con eventos no debe tirar error 500 (FK)', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    qaPublished('2027-01-01 00:00:00', '2027-01-31 00:00:00');

    $thrown = null;
    try {
        livewire(EditStation::class, ['record' => $this->station->id])->callAction(DeleteAction::class);
    } catch (\Throwable $ex) {
        $thrown = $ex;
    }

    expect($thrown)->toBeNull('Lanzó '.($thrown ? get_class($thrown) : ''))
        ->and(Station::find($this->station->id))->not->toBeNull();
});

it('admin: borrar un tipo de evento en uso no debe tirar error 500 (FK)', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    Event::factory()->for($this->station)->for($this->type)->create();

    $thrown = null;
    try {
        livewire(EditEventType::class, ['record' => $this->type->id])->callAction(DeleteAction::class);
    } catch (\Throwable $ex) {
        $thrown = $ex;
    }

    expect($thrown)->toBeNull('Lanzó '.($thrown ? get_class($thrown) : ''))
        ->and(EventType::find($this->type->id))->not->toBeNull();
});
