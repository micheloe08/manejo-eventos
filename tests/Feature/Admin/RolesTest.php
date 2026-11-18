<?php

use App\Filament\Resources\Sponsors\Pages\CreateSponsor;
use App\Filament\Resources\Stations\Pages\CreateStation;
use App\Models\EventType;
use App\Models\Sponsor;
use App\Models\Station;
use App\Models\User;
use Filament\Facades\Filament;

use function Pest\Livewire\livewire;

function panelUrl(string $path = ''): string
{
    return '/'.config('registro.panel_path').$path;
}

function operator(): User
{
    return User::factory()->create(['role' => 'operator', 'is_active' => true]);
}

function admin(): User
{
    return User::factory()->create(['role' => 'admin', 'is_active' => true]);
}

beforeEach(fn () => Filament::setCurrentPanel('admin'));

it('el operador no puede gestionar estaciones, tipos ni usuarios', function () {
    $this->actingAs(operator());
    $station = Station::factory()->create();
    $type = EventType::factory()->create();
    $user = User::factory()->create();

    $this->get(panelUrl('/stations'))->assertForbidden();
    $this->get(panelUrl("/stations/{$station->id}/edit"))->assertForbidden();
    $this->get(panelUrl("/event-types/{$type->id}/edit"))->assertForbidden();
    $this->get(panelUrl("/users/{$user->id}/edit"))->assertForbidden();
});

it('el administrador sí gestiona estaciones y usuarios', function () {
    $this->actingAs(admin());

    $this->get(panelUrl('/stations'))->assertOk();
    $this->get(panelUrl('/users'))->assertOk();
});

it('el operador sí gestiona patrocinadores', function () {
    $this->actingAs(operator());

    $this->get(panelUrl('/sponsors/create'))->assertOk();
    livewire(CreateSponsor::class)->fillForm(['name' => 'Tienda X'])->call('create')->assertHasNoFormErrors();
    expect(Sponsor::where('name', 'Tienda X')->exists())->toBeTrue();
});

it('un usuario inactivo no entra al panel', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin', 'is_active' => false]));

    $this->get(panelUrl())->assertForbidden();
});

it('valida prefijo de folio y colores', function () {
    $this->actingAs(admin());

    livewire(CreateStation::class)
        ->fillForm(['name' => 'Estación', 'slug' => 'estacion', 'folio_prefix' => 'nr', 'color_primary' => 'azul', 'color_secondary' => '#000000'])
        ->call('create')
        ->assertHasFormErrors(['folio_prefix', 'color_primary']);
});

it('normaliza el WhatsApp de la estación', function () {
    $this->actingAs(admin());

    livewire(CreateStation::class)
        ->fillForm(['name' => 'Estación', 'slug' => 'estacion', 'folio_prefix' => 'EST', 'color_primary' => '#112233', 'color_secondary' => '#445566', 'whatsapp_number' => '667 111 2233'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Station::where('slug', 'estacion')->first()->whatsapp_number)->toBe('+526671112233');
});

it('bloquea tras 5 intentos de login fallidos', function () {
    User::factory()->create(['email' => 'a@gpm.mx', 'role' => 'admin']);

    foreach (range(1, 5) as $i) {
        livewire(\Filament\Auth\Pages\Login::class)
            ->fillForm(['email' => 'a@gpm.mx', 'password' => 'incorrecta'])->call('authenticate')
            ->assertHasFormErrors(['email']);
    }

    livewire(\Filament\Auth\Pages\Login::class)
        ->fillForm(['email' => 'a@gpm.mx', 'password' => 'incorrecta'])->call('authenticate')
        ->assertNotified();
});

it('crea el primer administrador por consola', function () {
    $this->artisan('registro:crear-admin', ['email' => 'admin@gpm.mx', 'name' => 'Admin GPM'])
        ->expectsQuestion('Contraseña (mínimo 10 caracteres, letras y números)', 'Segura12345')
        ->assertSuccessful();

    $u = User::where('email', 'admin@gpm.mx')->first();
    expect($u->isAdmin())->toBeTrue()->and($u->is_active)->toBeTrue()
        ->and(\Illuminate\Support\Facades\Hash::check('Segura12345', $u->password))->toBeTrue();
});
