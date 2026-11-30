<?php

use App\Filament\Resources\Events\Pages\CreateEvent;
use App\Filament\Resources\Events\Pages\EditEvent;
use App\Models\Event;
use App\Models\EventType;
use App\Models\Station;
use App\Models\Ticket;
use App\Models\User;
use Filament\Facades\Filament;

use function Pest\Livewire\livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->actingAs(User::factory()->create(['role' => 'operator']));
    $this->station = Station::factory()->create();
    $this->type = EventType::factory()->create(['default_duplicate_rule' => 'per_event', 'default_questions' => [
        ['key' => 'red_social', 'label' => 'Usuario de red social', 'type' => 'short_text', 'required' => false, 'options' => null, 'help_text' => null],
    ]]);
});

function eventForm(array $o = []): array
{
    return array_merge([
        'station_id' => test()->station->id,
        'event_type_id' => test()->type->id,
        'name' => 'Rock Legends',
        'slug' => 'rock-legends',
        'event_date' => '2027-01-23 21:00:00',
        'registration_opens_at' => '2026-11-23 09:00:00',
        'registration_closes_at' => '2027-01-22 23:59:00',
        'duplicate_rule' => 'per_event',
        'is_published' => false,
    ], $o);
}

it('al crear un evento copia las preguntas del tipo y usa la plantilla de WhatsApp por defecto', function () {
    livewire(CreateEvent::class)->fillForm(eventForm())->call('create')->assertHasNoFormErrors();

    $e = Event::where('slug', 'rock-legends')->first();
    expect($e->questions()->pluck('key')->all())->toBe(['red_social'])
        ->and($e->whatsapp_template)->toBe(config('registro.default_whatsapp_template'));
});

it('valida que el cierre sea posterior a la apertura', function () {
    livewire(CreateEvent::class)
        ->fillForm(eventForm(['registration_closes_at' => '2026-11-01 00:00:00']))
        ->call('create')->assertHasFormErrors(['registration_closes_at']);
});

it('impide publicar un evento cuyo periodo se cruza con otro publicado', function () {
    Event::factory()->for($this->station)->create(['is_published' => true, 'registration_opens_at' => '2026-11-23 00:00', 'registration_closes_at' => '2027-01-22 23:59']);

    livewire(CreateEvent::class)
        ->fillForm(eventForm(['slug' => 'otro', 'is_published' => true, 'registration_opens_at' => '2027-01-10 00:00:00', 'registration_closes_at' => '2027-01-30 00:00:00']))
        ->call('create')->assertHasFormErrors(['is_published']);

    livewire(CreateEvent::class)
        ->fillForm(eventForm(['slug' => 'otro', 'is_published' => false, 'registration_opens_at' => '2027-01-10 00:00:00', 'registration_closes_at' => '2027-01-30 00:00:00']))
        ->call('create')->assertHasNoFormErrors();
});

it('permite volver a guardar el mismo evento publicado', function () {
    $e = Event::factory()->for($this->station)->create(['is_published' => true]);

    livewire(EditEvent::class, ['record' => $e->getRouteKey()])->fillForm(['name' => 'Nuevo nombre'])->call('save')->assertHasNoFormErrors();
    expect($e->fresh()->name)->toBe('Nuevo nombre');
});

it('normaliza el WhatsApp del evento', function () {
    livewire(CreateEvent::class)->fillForm(eventForm(['whatsapp_number' => '667-444-5566']))->call('create')->assertHasNoFormErrors();

    expect(Event::where('slug', 'rock-legends')->first()->whatsapp_number)->toBe('+526674445566');
});

it('al borrar una pregunta con respuestas la archiva', function () {
    $e = Event::factory()->for($this->station)->create();
    $q = $e->allQuestions()->create(['key' => 'red_social', 'label' => 'Red', 'type' => 'short_text', 'sort' => 1]);
    Ticket::factory()->for($e)->create(['answers' => ['red_social' => 'ana']]);

    \App\Filament\Resources\Events\RelationManagers\AllQuestionsRelationManager::archiveOrDelete($q);

    expect($q->fresh())->not->toBeNull()->and($q->fresh()->archived_at)->not->toBeNull();
});

it('borra de verdad una pregunta sin respuestas', function () {
    $e = Event::factory()->for($this->station)->create();
    $q = $e->allQuestions()->create(['key' => 'nueva', 'label' => 'Nueva', 'type' => 'short_text', 'sort' => 1]);

    \App\Filament\Resources\Events\RelationManagers\AllQuestionsRelationManager::archiveOrDelete($q);

    expect($q->fresh())->toBeNull();
});

it('no permite cambiar clave ni tipo de una pregunta que ya tiene respuestas', function () {
    $e = Event::factory()->for($this->station)->create();
    $q = $e->allQuestions()->create(['key' => 'red_social', 'label' => 'Red', 'type' => 'short_text', 'sort' => 1]);
    Ticket::factory()->for($e)->create(['answers' => ['red_social' => 'ana']]);

    livewire(\App\Filament\Resources\Events\RelationManagers\AllQuestionsRelationManager::class, ['ownerRecord' => $e, 'pageClass' => EditEvent::class])
        ->callAction(\Filament\Actions\Testing\TestAction::make('edit')->table($q), ['key' => 'renombrada', 'type' => 'number', 'label' => 'Red social'])
        ->assertHasNoFormErrors();

    expect($q->fresh()->key)->toBe('red_social')->and($q->fresh()->type->value)->toBe('short_text')->and($q->fresh()->label)->toBe('Red social');
});
