<?php

uses(Tests\TestCase::class, Illuminate\Foundation\Testing\RefreshDatabase::class);

use App\Filament\Resources\Events\Pages\EditEvent;
use App\Filament\Resources\Events\RelationManagers\AllQuestionsRelationManager;
use App\Filament\Resources\EventTypes\Pages\CreateEventType;
use App\Models\Event;
use App\Models\EventType;
use App\Models\Ticket;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;

use function Pest\Livewire\livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->actingAs(User::factory()->create(['role' => 'operator']));
    $this->event = Event::factory()->create();
});

function qaRm()
{
    return livewire(AllQuestionsRelationManager::class, ['ownerRecord' => test()->event, 'pageClass' => EditEvent::class]);
}

it('el operador ve y renderiza el relation manager de preguntas', function () {
    $this->event->allQuestions()->create(['key' => 'a', 'label' => 'Pregunta A', 'type' => 'short_text', 'sort' => 1]);
    qaRm()->assertOk()->assertSee('Pregunta A');
});

it('crea una pregunta y le asigna sort consecutivo', function () {
    $this->event->allQuestions()->create(['key' => 'a', 'label' => 'A', 'type' => 'short_text', 'sort' => 5]);

    qaRm()->callAction(TestAction::make('create')->table(), ['label' => 'Edad', 'key' => 'edad', 'type' => 'number', 'required' => true])
        ->assertHasNoFormErrors();

    expect($this->event->allQuestions()->where('key', 'edad')->first()->sort)->toBe(6);
});

it('rechaza clave duplicada dentro del mismo evento', function () {
    $this->event->allQuestions()->create(['key' => 'edad', 'label' => 'Edad', 'type' => 'number', 'sort' => 1]);

    qaRm()->callAction(TestAction::make('create')->table(), ['label' => 'Edad 2', 'key' => 'edad', 'type' => 'number'])
        ->assertHasFormErrors(['key']);
});

it('permite la misma clave en otro evento', function () {
    Event::factory()->create()->allQuestions()->create(['key' => 'edad', 'label' => 'Edad', 'type' => 'number', 'sort' => 1]);

    qaRm()->callAction(TestAction::make('create')->table(), ['label' => 'Edad', 'key' => 'edad', 'type' => 'number'])
        ->assertHasNoFormErrors();
});

it('rechaza clave duplicada contra una pregunta archivada (sus respuestas se mezclarían)', function () {
    $this->event->allQuestions()->create(['key' => 'edad', 'label' => 'Edad', 'type' => 'number', 'sort' => 1, 'archived_at' => now()]);

    qaRm()->callAction(TestAction::make('create')->table(), ['label' => 'Edad', 'key' => 'edad', 'type' => 'short_text'])
        ->assertHasFormErrors(['key']);
});

it('clave con mayúsculas/espacios se rechaza', function () {
    qaRm()->callAction(TestAction::make('create')->table(), ['label' => 'X', 'key' => 'Mi Clave', 'type' => 'short_text'])
        ->assertHasFormErrors(['key']);
});

it('opción múltiple / única exige opciones', function () {
    foreach (['single_choice', 'multi_choice'] as $type) {
        qaRm()->callAction(TestAction::make('create')->table(), ['label' => 'Talla', 'key' => 'talla_'.$type, 'type' => $type, 'options' => []])
            ->assertHasFormErrors(['options']);
    }
});

it('una pregunta respondida puede renombrar su etiqueta pero no clave ni tipo', function () {
    $q = $this->event->allQuestions()->create(['key' => 'talla', 'label' => 'Talla', 'type' => 'single_choice', 'options' => ['S', 'M'], 'sort' => 1]);
    Ticket::factory()->for($this->event)->create(['answers' => ['talla' => 'S']]);

    qaRm()->callAction(TestAction::make('edit')->table($q), ['label' => 'Talla de playera', 'key' => 'otra', 'options' => ['S', 'M', 'L']])
        ->assertHasNoFormErrors();

    $q->refresh();
    expect($q->label)->toBe('Talla de playera')->and($q->key)->toBe('talla')->and($q->type->value)->toBe('single_choice')
        ->and($q->options)->toBe(['S', 'M', 'L']);
});

it('pregunta sin respuestas sí permite cambiar clave', function () {
    $q = $this->event->allQuestions()->create(['key' => 'talla', 'label' => 'Talla', 'type' => 'short_text', 'sort' => 1]);

    qaRm()->callAction(TestAction::make('edit')->table($q), ['key' => 'talla_nueva'])->assertHasNoFormErrors();
    expect($q->fresh()->key)->toBe('talla_nueva');
});

it('acción Quitar: archiva si hay respuestas y desaparece de la tabla', function () {
    $q = $this->event->allQuestions()->create(['key' => 'red', 'label' => 'Red social', 'type' => 'short_text', 'sort' => 1]);
    Ticket::factory()->for($this->event)->create(['answers' => ['red' => 'ana']]);

    qaRm()->callAction(TestAction::make('quitar')->table($q))->assertCanNotSeeTableRecords([$q]);
    expect($q->fresh()->archived_at)->not->toBeNull();
});

it('acción Quitar: una respuesta false/0 cuenta como respuesta (archiva, no borra)', function () {
    $q = $this->event->allQuestions()->create(['key' => 'acepta', 'label' => 'Acepta', 'type' => 'boolean', 'sort' => 1]);
    Ticket::factory()->for($this->event)->create(['answers' => ['acepta' => false]]);

    qaRm()->callAction(TestAction::make('quitar')->table($q));
    expect($q->fresh())->not->toBeNull();
});

it('acción Quitar: una respuesta null explícita (no respondida) borra la pregunta', function () {
    $q = $this->event->allQuestions()->create(['key' => 'opcional', 'label' => 'Opcional', 'type' => 'short_text', 'sort' => 1]);
    Ticket::factory()->for($this->event)->create(['answers' => ['opcional' => null]]);

    qaRm()->callAction(TestAction::make('quitar')->table($q));
    expect($q->fresh())->toBeNull();
});

it('plantilla de tipo de evento: rechaza claves duplicadas dentro del repeater', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));

    livewire(CreateEventType::class)->fillForm([
        'name' => 'Concierto', 'slug' => 'concierto', 'default_duplicate_rule' => 'per_event',
        'default_questions' => [
            ['label' => 'Edad', 'key' => 'edad', 'type' => 'number', 'required' => false],
            ['label' => 'Edad otra vez', 'key' => 'edad', 'type' => 'number', 'required' => false],
        ],
    ])->call('create')->assertHasFormErrors();

    expect(EventType::where('slug', 'concierto')->exists())->toBeFalse();
});

it('editar una pregunta de opción única SIN respuestas permite cambiar sus opciones', function () {
    $q = $this->event->allQuestions()->create(['key' => 'talla', 'label' => 'Talla', 'type' => 'single_choice', 'options' => ['S', 'M'], 'sort' => 1]);

    qaRm()->mountAction(TestAction::make('edit')->table($q))
        ->assertFormFieldVisible('options')
        ->setActionData(['options' => ['S', 'M', 'L']])
        ->callMountedAction()
        ->assertHasNoFormErrors();

    expect($q->fresh()->options)->toBe(['S', 'M', 'L']);
});

it('editar una pregunta de opción única CON respuestas muestra el campo opciones', function () {
    $q = $this->event->allQuestions()->create(['key' => 'talla', 'label' => 'Talla', 'type' => 'single_choice', 'options' => ['S', 'M'], 'sort' => 1]);
    Ticket::factory()->for($this->event)->create(['answers' => ['talla' => 'S']]);

    qaRm()->mountAction(TestAction::make('edit')->table($q))->assertFormFieldVisible('options');
});

it('crear un evento desde un tipo con claves duplicadas en la plantilla no debe tirar error 500', function () {
    $station = \App\Models\Station::factory()->create();
    $type = EventType::factory()->create(['default_duplicate_rule' => 'per_event', 'default_questions' => [
        ['label' => 'Edad', 'key' => 'edad', 'type' => 'number', 'required' => false],
        ['label' => 'Edad 2', 'key' => 'edad', 'type' => 'number', 'required' => false],
    ]]);

    $thrown = null;
    try {
        livewire(\App\Filament\Resources\Events\Pages\CreateEvent::class)->fillForm([
            'station_id' => $station->id, 'event_type_id' => $type->id, 'name' => 'Dup', 'slug' => 'dup',
            'registration_opens_at' => '2027-05-01 00:00:00', 'registration_closes_at' => '2027-05-30 00:00:00',
            'duplicate_rule' => 'per_event', 'is_published' => false,
        ])->call('create');
    } catch (\Throwable $e) {
        $thrown = $e;
    }

    expect($thrown)->toBeNull('Lanzó '.($thrown ? get_class($thrown) : ''));
});
