<?php

uses(Tests\TestCase::class, Illuminate\Foundation\Testing\RefreshDatabase::class);

use App\Filament\Resources\Tickets\Pages\CreateTicket;
use App\Filament\Resources\Tickets\Pages\ListTickets;
use App\Models\Event;
use App\Models\Person;
use App\Models\Sponsor;
use App\Models\Ticket;
use App\Models\User;
use Filament\Facades\Filament;

use function Pest\Livewire\livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->actingAs(User::factory()->create(['role' => 'operator']));
    $this->event = Event::factory()->create();
});

function qaTicket(array $o = []): array
{
    return array_merge(['event_id' => test()->event->id, 'phone' => '667 123 4567', 'full_name' => 'Ana Ruiz', 'privacy_by_phone' => true, 'promo' => false], $o);
}

it('el mismo celular con otro formato (+52 / 521) se detecta como duplicado', function () {
    livewire(CreateTicket::class)->fillForm(qaTicket())->call('create')->assertHasNoFormErrors();
    livewire(CreateTicket::class)->fillForm(qaTicket(['phone' => '+52 1 667 123 4567']))->call('create')->assertHasFormErrors(['phone']);

    expect(Ticket::count())->toBe(1);
});

it('el mismo celular en otro evento sí se permite', function () {
    $other = Event::factory()->create();
    livewire(CreateTicket::class)->fillForm(qaTicket())->call('create')->assertHasNoFormErrors();
    livewire(CreateTicket::class)->fillForm(qaTicket(['event_id' => $other->id]))->call('create')->assertHasNoFormErrors();

    expect(Ticket::count())->toBe(2);
});

it('persona nueva sin nombre: el error debe mostrarse en el campo full_name del formulario', function () {
    livewire(CreateTicket::class)->fillForm(qaTicket(['full_name' => '']))->call('create')
        ->assertHasFormErrors(['full_name']);

    expect(Ticket::count())->toBe(0);
});

it('persona existente sin nombre usa el nombre guardado', function () {
    Person::factory()->create(['phone' => '+526671234567', 'full_name' => 'Guardada']);
    livewire(CreateTicket::class)->fillForm(qaTicket(['full_name' => '']))->call('create')->assertHasNoFormErrors();

    expect(Ticket::first()->full_name)->toBe('Guardada');
});

it('sin aceptar el aviso de privacidad no se crea', function () {
    livewire(CreateTicket::class)->fillForm(qaTicket(['privacy_by_phone' => false]))->call('create')->assertHasFormErrors(['privacy_by_phone']);
    expect(Ticket::count())->toBe(0);
});

it('patrocinador no ligado al evento se rechaza', function () {
    $ajeno = Sponsor::factory()->create();

    livewire(CreateTicket::class)->fillForm(qaTicket(['sponsor_id' => $ajeno->id]))->call('create')->assertHasFormErrors(['sponsor_id']);
    expect(Ticket::count())->toBe(0);
});

it('evento inexistente se rechaza con error de formulario', function () {
    livewire(CreateTicket::class)->fillForm(qaTicket(['event_id' => 999999]))->call('create')->assertHasFormErrors(['event_id']);
});

it('pregunta obligatoria del evento se exige en alta manual', function () {
    $this->event->allQuestions()->create(['key' => 'edad', 'label' => 'Edad', 'type' => 'number', 'required' => true, 'sort' => 1]);

    livewire(CreateTicket::class)->fillForm(qaTicket())->call('create')->assertHasFormErrors(['answers.edad']);
    livewire(CreateTicket::class)->fillForm(qaTicket(['answers' => ['edad' => 30]]))->call('create')->assertHasNoFormErrors();
    expect(Ticket::first()->answers)->toHaveKey('edad');
});

it('respuestas a claves que no existen se descartan', function () {
    livewire(CreateTicket::class)->fillForm(qaTicket(['answers' => ['inyectada' => 'x']]))->call('create')->assertHasNoFormErrors();
    expect(Ticket::first()->answers)->not->toHaveKey('inyectada');
});

it('la lista de boletos renderiza, filtra por evento y no tiene acciones de editar/borrar ni bulk', function () {
    $t = Ticket::factory()->for($this->event)->create();
    $otro = Ticket::factory()->for(Event::factory()->create(['is_published' => false]))->create();

    livewire(ListTickets::class)->assertOk()
        ->assertCanSeeTableRecords([$t])->assertCanNotSeeTableRecords([$otro])
        ->assertTableActionDoesNotExist('edit')
        ->assertTableActionDoesNotExist('delete')
        ->assertTableBulkActionDoesNotExist('delete');
});

it('botón Excel apunta a la ruta de exportación del evento filtrado', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    livewire(ListTickets::class)->assertActionHasUrl(\Filament\Actions\Testing\TestAction::make('excel')->table(), route('panel.tickets.export', $this->event));
});

it('el Excel exportado neutraliza fórmulas (CSV/Excel injection)', function () {
    $p = Person::factory()->create(['phone' => '+526670000000']);
    Ticket::factory()->for($this->event)->for($p)->create(['full_name' => '=HYPERLINK("http://x","clic")']);
    $this->actingAs(User::factory()->create(['role' => 'admin'])); // decisión 2: solo el admin descarga

    $res = $this->get(route('panel.tickets.export', $this->event))->assertOk();
    $rows = \Spatie\SimpleExcel\SimpleExcelReader::create($res->baseResponse->getFile()->getPathname(), 'xlsx')->noHeaderRow()->getRows()->all();

    $flat = collect($rows)->flatten()->all();
    expect($flat)->not->toContain('=HYPERLINK("http://x","clic")');
});
