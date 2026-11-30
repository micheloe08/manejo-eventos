<?php

use App\Filament\Resources\EventTypes\Pages\EditEventType;
use App\Filament\Resources\Events\Pages\EditEvent;
use App\Filament\Resources\Sponsors\Pages\EditSponsor;
use App\Filament\Resources\Stations\Pages\EditStation;
use App\Models\Event;
use App\Models\EventType;
use App\Models\Sponsor;
use App\Models\Station;
use App\Models\Ticket;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Gate;

use function Pest\Livewire\livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->admin = User::factory()->create(['role' => 'admin']);
    $this->operator = User::factory()->create(['role' => 'operator']);
});

it('el operador no puede borrar un evento vacío y ve el motivo', function () {
    $this->actingAs($this->operator);
    $e = Event::factory()->create(['is_published' => false]);

    livewire(EditEvent::class, ['record' => $e->getRouteKey()])
        ->callAction(DeleteAction::class)
        ->assertNotified('Solo el administrador puede borrar eventos.');

    expect(Event::find($e->id))->not->toBeNull();
});

it('el admin no puede borrar un evento con boletos y ve el motivo', function () {
    $this->actingAs($this->admin);
    $e = Event::factory()->create();
    Ticket::factory()->for($e)->create();

    livewire(EditEvent::class, ['record' => $e->getRouteKey()])
        ->callAction(DeleteAction::class)
        ->assertNotified('No se puede borrar este evento porque ya tiene 1 registro. Si ya no quieres mostrarlo, despublícalo.');

    expect(Event::find($e->id))->not->toBeNull();
});

it('el admin sí borra un evento sin boletos', function () {
    $this->actingAs($this->admin);
    $e = Event::factory()->create();

    livewire(EditEvent::class, ['record' => $e->getRouteKey()])->callAction(DeleteAction::class);

    expect(Event::find($e->id))->toBeNull();
});

it('el admin no puede borrar una estación con eventos', function () {
    $this->actingAs($this->admin);
    $s = Station::factory()->create();
    Event::factory()->for($s)->create();

    livewire(EditStation::class, ['record' => $s->id])
        ->callAction(DeleteAction::class)
        ->assertNotified('No se puede borrar esta estación porque tiene 1 evento.');

    expect(Station::find($s->id))->not->toBeNull();
});

it('el admin sí borra una estación sin eventos', function () {
    $this->actingAs($this->admin);
    $s = Station::factory()->create();

    livewire(EditStation::class, ['record' => $s->id])->callAction(DeleteAction::class);

    expect(Station::find($s->id))->toBeNull();
});

it('el admin no puede borrar un tipo de evento en uso', function () {
    $this->actingAs($this->admin);
    $t = EventType::factory()->create();
    Event::factory()->for($t)->create();

    livewire(EditEventType::class, ['record' => $t->id])
        ->callAction(DeleteAction::class)
        ->assertNotified('No se puede borrar este tipo de evento porque lo usa 1 evento.');

    expect(EventType::find($t->id))->not->toBeNull();
});

it('el admin sí borra un tipo de evento sin uso', function () {
    $this->actingAs($this->admin);
    $t = EventType::factory()->create();

    livewire(EditEventType::class, ['record' => $t->id])->callAction(DeleteAction::class);

    expect(EventType::find($t->id))->toBeNull();
});

it('el operador no puede borrar un patrocinador', function () {
    $this->actingAs($this->operator);
    $sp = Sponsor::factory()->create();

    livewire(EditSponsor::class, ['record' => $sp->id])
        ->callAction(DeleteAction::class)
        ->assertNotified('Solo el administrador puede borrar patrocinadores.');

    expect(Sponsor::find($sp->id))->not->toBeNull();
});

it('el admin no puede borrar un patrocinador con boletos', function () {
    $this->actingAs($this->admin);
    $sp = Sponsor::factory()->create();
    Ticket::factory()->create(['sponsor_id' => $sp->id]);

    livewire(EditSponsor::class, ['record' => $sp->id])
        ->callAction(DeleteAction::class)
        ->assertNotified('No se puede borrar este patrocinador porque tiene 1 registro.');

    expect(Sponsor::find($sp->id))->not->toBeNull();
});

it('el admin sí borra un patrocinador sin boletos', function () {
    $this->actingAs($this->admin);
    $sp = Sponsor::factory()->create();

    livewire(EditSponsor::class, ['record' => $sp->id])->callAction(DeleteAction::class);

    expect(Sponsor::find($sp->id))->toBeNull();
});

it('la política de eventos explica por qué el operador no borra', function () {
    $e = Event::factory()->create();

    expect(Gate::forUser($this->operator)->inspect('delete', $e)->message())
        ->toBe('Solo el administrador puede borrar eventos.')
        ->and(Gate::forUser($this->operator)->allows('deleteAny', Event::class))->toBeFalse();
});
