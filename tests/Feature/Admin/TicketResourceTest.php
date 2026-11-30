<?php

use App\Filament\Resources\People\Pages\ViewPerson;
use App\Filament\Resources\Tickets\Pages\CreateTicket;
use App\Models\ConsentLog;
use App\Models\Event;
use App\Models\Person;
use App\Models\Ticket;
use App\Models\User;
use Filament\Facades\Filament;

use function Pest\Livewire\livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->user = User::factory()->create(['role' => 'operator']);
    $this->actingAs($this->user);
    $this->event = Event::factory()->create();
});

function ticketForm(array $o = []): array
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

it('da de alta un boleto desde el panel con origen panel y consentimiento por teléfono', function () {
    livewire(CreateTicket::class)->fillForm(ticketForm())->call('create')->assertHasNoFormErrors();

    $t = Ticket::first();
    expect($t->source->value)->toBe('panel')
        ->and($t->created_by_user_id)->toBe($this->user->id)
        ->and(ConsentLog::where('channel', 'phone')->where('type', 'privacy')->count())->toBe(1);
});

it('el alta manual usa la misma regla de duplicado', function () {
    livewire(CreateTicket::class)->fillForm(ticketForm())->call('create')->assertHasNoFormErrors();
    livewire(CreateTicket::class)->fillForm(ticketForm())->call('create')->assertHasFormErrors(['phone']);

    expect(Ticket::count())->toBe(1);
});

it('el alta manual exige marcar que aceptó el aviso por teléfono', function () {
    livewire(CreateTicket::class)->fillForm(ticketForm(['privacy_by_phone' => false]))->call('create')->assertHasFormErrors(['privacy_by_phone']);
});

it('valida el celular en el alta manual', function () {
    livewire(CreateTicket::class)->fillForm(ticketForm(['phone' => '123']))->call('create')->assertHasFormErrors(['phone']);
});

it('la ficha de persona lista sus boletos', function () {
    $p = Person::factory()->create();
    Ticket::factory()->for($p)->for($this->event)->create(['folio' => 'NRGY-ZZZZ-YYYY']);

    livewire(ViewPerson::class, ['record' => $p->getRouteKey()])->assertOk();
    livewire(\App\Filament\Resources\People\RelationManagers\TicketsRelationManager::class, ['ownerRecord' => $p, 'pageClass' => ViewPerson::class])
        ->assertCanSeeTableRecords($p->tickets);
});

it('el administrador descarga el Excel del evento', function () {
    Ticket::factory()->for($this->event)->create();
    $this->actingAs(User::factory()->create(['role' => 'admin']));

    $this->get(route('panel.tickets.export', $this->event))->assertOk()->assertDownload();
});

it('un invitado no descarga el Excel', function () {
    auth()->logout();

    // Un invitado recibe 404: la exportación no revela la ruta del panel.
    $this->get(route('panel.tickets.export', $this->event))->assertNotFound();
});

it('un operador no descarga el Excel ni ve el botón', function () {
    $this->get(route('panel.tickets.export', $this->event))->assertForbidden();

    livewire(\App\Filament\Resources\Tickets\Pages\ListTickets::class)->assertActionHidden(\Filament\Actions\Testing\TestAction::make('excel')->table());
});
