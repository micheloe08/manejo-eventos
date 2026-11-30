<?php

use App\Filament\Resources\EventTypes\Pages\CreateEventType;
use App\Filament\Resources\Events\Pages\CreateEvent;
use App\Filament\Resources\Events\Pages\EditEvent;
use App\Models\Event;
use App\Models\EventType;
use App\Models\Station;
use App\Models\User;
use Filament\Facades\Filament;

use function Pest\Livewire\livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    $this->station = Station::factory()->create();
});

function templateEventForm(EventType $type, array $o = []): array
{
    return array_merge([
        'station_id' => test()->station->id,
        'event_type_id' => $type->id,
        'name' => 'Atínale al precio',
        'slug' => 'atinale',
        'registration_opens_at' => '2027-03-01 00:00:00',
        'registration_closes_at' => '2027-03-10 00:00:00',
        'duplicate_rule' => 'per_event',
        'is_published' => false,
    ], $o);
}

it('la plantilla del tipo de evento rechaza claves repetidas', function () {
    $q = fn (string $label) => ['label' => $label, 'key' => 'edad', 'type' => 'short_text', 'required' => false];

    livewire(CreateEventType::class)
        ->fillForm(['name' => 'Concurso', 'slug' => 'concurso', 'default_duplicate_rule' => 'per_event', 'default_questions' => [$q('Edad'), $q('Edad otra vez')]])
        ->call('create')
        ->assertHasFormErrors();

    expect(EventType::where('slug', 'concurso')->exists())->toBeFalse();
});

it('crear un evento con una plantilla vieja con claves repetidas no truena y conserva la primera', function () {
    $type = EventType::factory()->create(['default_questions' => [
        ['key' => 'edad', 'label' => 'Edad', 'type' => 'short_text', 'required' => false],
        ['key' => 'edad', 'label' => 'Edad repetida', 'type' => 'short_text', 'required' => false],
        ['key' => '', 'label' => 'Sin clave', 'type' => 'short_text', 'required' => false],
    ]]);

    livewire(CreateEvent::class)->fillForm(templateEventForm($type))->call('create')->assertHasNoFormErrors();

    $event = Event::where('slug', 'atinale')->firstOrFail();
    expect($event->allQuestions()->pluck('label')->all())->toBe(['Edad']);
});

it('el evento acepta la regla por patrocinador que trae su tipo', function () {
    $type = EventType::factory()->create(['default_duplicate_rule' => 'per_sponsor']);

    livewire(CreateEvent::class)
        ->fillForm(templateEventForm($type, ['duplicate_rule' => 'per_sponsor']))
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Event::where('slug', 'atinale')->value('duplicate_rule')->value)->toBe('per_sponsor');
});

it('editar un evento con regla por patrocinador la conserva', function () {
    $e = Event::factory()->for($this->station)->create(['duplicate_rule' => 'per_sponsor']);

    livewire(EditEvent::class, ['record' => $e->getRouteKey()])
        ->fillForm(['name' => 'Otro nombre'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($e->fresh()->duplicate_rule->value)->toBe('per_sponsor');
});
