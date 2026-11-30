<?php

use App\Filament\Resources\Tickets\Pages\CreateTicket;
use App\Models\Event;
use App\Models\Ticket;
use App\Models\User;
use Filament\Facades\Filament;

use function Pest\Livewire\livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->actingAs(User::factory()->create(['role' => 'operator']));
    $this->event = Event::factory()->create();
});

function manualTicket(array $o = []): array
{
    return array_merge([
        'event_id' => test()->event->id,
        'phone' => '667 123 4567',
        'full_name' => 'Ana Ruiz',
        'email' => null,
        'sponsor_id' => null,
        'privacy_by_phone' => true,
        'promo' => false,
    ], $o);
}

it('alta manual de persona nueva sin nombre muestra el error junto al campo', function () {
    livewire(CreateTicket::class)
        ->fillForm(manualTicket(['full_name' => null]))
        ->call('create')
        ->assertHasFormErrors(['full_name']);

    expect(Ticket::count())->toBe(0);
});

it('alta manual guarda Sí/No como booleano igual que el registro público', function (string $choice, bool $expected) {
    $this->event->allQuestions()->create(['key' => 'acepta', 'label' => '¿Acepta?', 'type' => 'boolean', 'required' => true, 'sort' => 1]);

    livewire(CreateTicket::class)
        ->fillForm(manualTicket(['answers' => ['acepta' => $choice]]))
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Ticket::first()->answers['acepta'])->toBe($expected);
})->with([
    'Sí' => ['1', true],
    'No' => ['0', false],
]);
