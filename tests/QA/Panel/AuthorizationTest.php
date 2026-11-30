<?php

uses(Tests\TestCase::class, Illuminate\Foundation\Testing\RefreshDatabase::class);

use App\Filament\Pages\ImportHistorical;
use App\Filament\Resources\EventTypes\Pages\CreateEventType;
use App\Filament\Resources\EventTypes\Pages\ListEventTypes;
use App\Filament\Resources\Events\Pages\EditEvent;
use App\Filament\Resources\Stations\Pages\CreateStation;
use App\Filament\Resources\Stations\Pages\EditStation;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\Event;
use App\Models\EventType;
use App\Models\Person;
use App\Models\Sponsor;
use App\Models\Station;
use App\Models\Ticket;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;

use function Pest\Livewire\livewire;

function qaUrl(string $path = ''): string
{
    return '/'.config('registro.panel_path').$path;
}

function qaUser(string $role, bool $active = true): User
{
    return User::factory()->create(['role' => $role, 'is_active' => $active]);
}

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->station = Station::factory()->create();
    $this->type = EventType::factory()->create();
    $this->event = Event::factory()->for($this->station)->for($this->type)->create();
    $this->sponsor = Sponsor::factory()->create();
    $this->person = Person::factory()->create();
    $this->ticket = Ticket::factory()->for($this->event)->for($this->person)->create();
    $this->other = User::factory()->create(['role' => 'operator']);
});

/** Rutas compartidas (ambos roles) */
function qaSharedPages(): array
{
    return [
        '', '/events', '/events/create', '/events/{event}/edit',
        '/sponsors', '/sponsors/create', '/sponsors/{sponsor}/edit',
        '/people', '/people/{person}',
        '/tickets', '/tickets/create',
    ];
}

/** Rutas solo admin */
function qaAdminPages(): array
{
    return [
        '/stations', '/stations/create', '/stations/{station}/edit',
        '/event-types', '/event-types/create', '/event-types/{type}/edit',
        '/users', '/users/create', '/users/{user}/edit',
        '/import-historical',
    ];
}

function qaResolve(string $p): string
{
    $t = test();

    return qaUrl(strtr($p, [
        '{event}' => $t->event->getRouteKey(), '{sponsor}' => $t->sponsor->id, '{person}' => $t->person->id,
        '{station}' => $t->station->id, '{type}' => $t->type->id, '{user}' => $t->other->id,
    ]));
}

it('admin: todas las páginas del panel renderizan 200', function () {
    $this->actingAs(qaUser('admin'));

    foreach (array_merge(qaSharedPages(), qaAdminPages()) as $p) {
        $res = $this->get(qaResolve($p));
        expect($res->status())->toBe(200, "GET {$p} devolvió {$res->status()}");
    }
});

it('operador: páginas compartidas 200 y páginas de admin 403', function () {
    $this->actingAs(qaUser('operator'));

    foreach (qaSharedPages() as $p) {
        $res = $this->get(qaResolve($p));
        expect($res->status())->toBe(200, "GET {$p} devolvió {$res->status()}");
    }
    foreach (qaAdminPages() as $p) {
        $res = $this->get(qaResolve($p));
        expect($res->status())->toBe(403, "GET {$p} devolvió {$res->status()}");
    }
});

it('invitado: páginas del panel redirigen al login', function () {
    foreach (array_merge(qaSharedPages(), qaAdminPages()) as $p) {
        $this->get(qaResolve($p))->assertRedirect(qaUrl('/login'));
    }
});

it('usuario inactivo (operador y admin) recibe 403 en todo el panel', function () {
    foreach (['operator', 'admin'] as $role) {
        $this->actingAs(qaUser($role, false));
        $this->get(qaUrl())->assertForbidden();
        $this->get(qaUrl('/events'))->assertForbidden();
        $this->get(qaUrl('/tickets'))->assertForbidden();
    }
});

it('usuario con rol inválido en BD no entra al panel (403, no 500)', function () {
    $u = qaUser('operator');
    DB::table('users')->where('id', $u->id)->update(['role' => 'superuser']);

    $this->actingAs(User::find($u->id));
    expect($this->get(qaUrl())->status())->toBe(403);
});

it('usuario con rol vacío en BD no entra al panel (403, no 500)', function () {
    $u = qaUser('operator');
    DB::table('users')->where('id', $u->id)->update(['role' => '']);

    $this->actingAs(User::find($u->id));
    expect($this->get(qaUrl())->status())->toBe(403);
});

it('operador no puede montar componentes Livewire de admin', function () {
    $this->actingAs(qaUser('operator'));

    livewire(ListEventTypes::class)->assertForbidden();
    livewire(CreateEventType::class)->assertForbidden();
    livewire(CreateStation::class)->assertForbidden();
    livewire(EditStation::class, ['record' => $this->station->id])->assertForbidden();
    livewire(CreateUser::class)->assertForbidden();
    livewire(EditUser::class, ['record' => $this->other->id])->assertForbidden();
    livewire(ImportHistorical::class)->assertForbidden();
});

it('operador no puede escalarse a admin (sin acceso a EditUser de sí mismo)', function () {
    $me = qaUser('operator');
    $this->actingAs($me);

    $this->get(qaUrl("/users/{$me->id}/edit"))->assertForbidden();
    expect($me->fresh()->isAdmin())->toBeFalse();
});

it('boletos: no existe ruta de edición ni de vista', function () {
    $this->actingAs(qaUser('admin'));

    $this->get(qaUrl("/tickets/{$this->ticket->id}/edit"))->assertNotFound();
    $this->get(qaUrl("/tickets/{$this->ticket->id}"))->assertNotFound();
});

it('personas: no existe alta ni edición (solo lectura)', function () {
    $this->actingAs(qaUser('admin'));

    $this->get(qaUrl("/people/{$this->person->id}/edit"))->assertNotFound();
    // /people/create colisiona con /people/{record}: no debe dar 200 de un formulario de alta
    expect($this->get(qaUrl('/people/create'))->status())->toBe(404);
});

it('exportación Excel: un invitado recibe 404 y no descubre la ruta del panel', function () {
    $this->get(route('panel.tickets.export', $this->event))->assertNotFound();
});

it('exportación Excel: inactivo y operador 403, admin 200 (decisión 2: solo el admin descarga)', function () {
    $this->actingAs(qaUser('operator', false));
    $this->get(route('panel.tickets.export', $this->event))->assertForbidden();

    $this->actingAs(qaUser('operator'));
    $this->get(route('panel.tickets.export', $this->event))->assertForbidden();

    $this->actingAs(qaUser('admin'));
    $this->get(route('panel.tickets.export', $this->event))->assertOk();
});

it('exportación Excel: evento inexistente 404', function () {
    $this->actingAs(qaUser('admin'));
    $this->get(qaUrl('/exportar/no-existe'))->assertNotFound();
});

it('operador NO puede borrar eventos (EventPolicy) y ve el motivo', function () {
    $this->actingAs(qaUser('operator'));
    $empty = Event::factory()->for($this->station)->create(['is_published' => false]);

    livewire(EditEvent::class, ['record' => $empty->getRouteKey()])
        ->callAction(DeleteAction::class)
        ->assertNotified('Solo el administrador puede borrar eventos.');

    expect(Event::find($empty->id))->not->toBeNull();
});

it('ni el operador ni el admin borran patrocinadores con boletos ligados', function () {
    $this->event->sponsors()->attach($this->sponsor);
    $this->ticket->update(['sponsor_id' => $this->sponsor->id]);

    $this->actingAs(qaUser('operator'));
    livewire(\App\Filament\Resources\Sponsors\Pages\EditSponsor::class, ['record' => $this->sponsor->id])
        ->callAction(DeleteAction::class)
        ->assertNotified('Solo el administrador puede borrar patrocinadores.');

    $this->actingAs(qaUser('admin'));
    livewire(\App\Filament\Resources\Sponsors\Pages\EditSponsor::class, ['record' => $this->sponsor->id])
        ->callAction(DeleteAction::class)
        ->assertNotified('No se puede borrar este patrocinador porque tiene 1 registro.');

    expect(Sponsor::find($this->sponsor->id))->not->toBeNull()
        ->and($this->ticket->fresh()->sponsor_id)->toBe($this->sponsor->id);
});
