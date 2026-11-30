<?php

uses(Tests\TestCase::class, Illuminate\Foundation\Testing\RefreshDatabase::class);

use App\Filament\Resources\Stations\Pages\CreateStation;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\Station;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;

use function Pest\Livewire\livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    $this->actingAs($this->admin);
});

function qaStation(array $o = []): array
{
    return array_merge(['name' => 'Estación QA', 'slug' => 'estacion-qa', 'folio_prefix' => 'QAX', 'color_primary' => '#112233', 'color_secondary' => '#AABBCC'], $o);
}

it('prefijo de folio: minúsculas, 1 letra, 7 letras, dígitos se rechazan', function () {
    foreach (['qax', 'Q', 'ABCDEFG', 'AB1', 'ÑAB', 'AB '] as $bad) {
        livewire(CreateStation::class)->fillForm(qaStation(['folio_prefix' => $bad]))->call('create')
            ->assertHasFormErrors(['folio_prefix']);
    }
});

it('prefijo de folio de 2 y 6 letras se acepta', function () {
    livewire(CreateStation::class)->fillForm(qaStation(['folio_prefix' => 'AB']))->call('create')->assertHasNoFormErrors();
    livewire(CreateStation::class)->fillForm(qaStation(['slug' => 'otra', 'folio_prefix' => 'ABCDEF']))->call('create')->assertHasNoFormErrors();
});

it('prefijo de folio duplicado se rechaza', function () {
    Station::factory()->create(['folio_prefix' => 'NRGY']);
    livewire(CreateStation::class)->fillForm(qaStation(['folio_prefix' => 'NRGY']))->call('create')->assertHasFormErrors(['folio_prefix']);
});

it('colores: hex de 3 dígitos, sin # o nombres se rechazan', function () {
    foreach (['#fff', '112233', 'red', '#GGGGGG', 'rgb(0,0,0)'] as $bad) {
        livewire(CreateStation::class)->fillForm(qaStation(['color_primary' => $bad]))->call('create')
            ->assertHasFormErrors(['color_primary']);
    }
});

it('usuarios: la contraseña débil se rechaza al crear', function () {
    foreach (['corta1', 'sololetrasss', '1234567890'] as $bad) {
        livewire(CreateUser::class)->fillForm(['name' => 'X', 'email' => 'x@gpm.mx', 'role' => 'operator', 'is_active' => true, 'password' => $bad])
            ->call('create')->assertHasFormErrors(['password']);
    }
});

it('usuarios: editar sin contraseña conserva la anterior', function () {
    $u = User::factory()->create(['role' => 'operator', 'password' => 'Original12345']);
    $hash = $u->password;

    livewire(EditUser::class, ['record' => $u->id])->fillForm(['name' => 'Nuevo', 'password' => ''])->call('save')->assertHasNoFormErrors();
    expect($u->fresh()->password)->toBe($hash);
});

it('usuarios: rol inválido se rechaza', function () {
    livewire(CreateUser::class)->fillForm(['name' => 'X', 'email' => 'x@gpm.mx', 'role' => 'superuser', 'is_active' => true, 'password' => 'Segura12345'])
        ->call('create')->assertHasFormErrors(['role']);
});

it('el admin NO debería poder desactivarse a sí mismo (riesgo de quedarse sin admin)', function () {
    livewire(EditUser::class, ['record' => $this->admin->id])->fillForm(['is_active' => false])->call('save');

    expect($this->admin->fresh()->is_active)->toBeTrue();
});

it('el último admin NO debería poder quitarse el rol de admin', function () {
    livewire(EditUser::class, ['record' => $this->admin->id])->fillForm(['role' => 'operator'])->call('save');

    expect($this->admin->fresh()->isAdmin())->toBeTrue();
});

it('el admin NO debería poder borrarse a sí mismo', function () {
    livewire(EditUser::class, ['record' => $this->admin->id])->callAction(DeleteAction::class);

    expect(User::find($this->admin->id))->not->toBeNull();
});

it('desactivar un operador lo saca del panel en su siguiente petición', function () {
    $op = User::factory()->create(['role' => 'operator']);
    livewire(EditUser::class, ['record' => $op->id])->fillForm(['is_active' => false])->call('save')->assertHasNoFormErrors();

    $this->actingAs($op->fresh());
    $this->get('/'.config('registro.panel_path'))->assertForbidden();
});

it('crear-admin: rechaza contraseñas débiles', function () {
    foreach (['corta1', 'sololetrasaaa', '12345678901', ''] as $bad) {
        $this->artisan('registro:crear-admin', ['email' => 'a@gpm.mx', 'name' => 'A'])
            ->expectsQuestion('Contraseña (mínimo 10 caracteres, letras y números)', $bad)
            ->assertFailed();
    }
    expect(User::where('email', 'a@gpm.mx')->exists())->toBeFalse();
});

it('crear-admin: rechaza email inválido', function () {
    $this->artisan('registro:crear-admin', ['email' => 'no-es-email', 'name' => 'A'])
        ->expectsQuestion('Contraseña (mínimo 10 caracteres, letras y números)', 'Segura12345')
        ->assertFailed();
});

it('crear-admin: contraseñas triviales "aaaaaaaaa1" / "password123" deberían rechazarse', function () {
    foreach (['aaaaaaaaa1', 'password123'] as $i => $weak) {
        $this->artisan('registro:crear-admin', ['email' => "w{$i}@gpm.mx", 'name' => 'W'])
            ->expectsQuestion('Contraseña (mínimo 10 caracteres, letras y números)', $weak)
            ->assertFailed();
    }
});

it('crear-admin sobre un email de operador existente lo promueve a admin y le cambia la contraseña', function () {
    $op = User::factory()->create(['email' => 'op@gpm.mx', 'role' => 'operator', 'is_active' => false]);

    $this->artisan('registro:crear-admin', ['email' => 'op@gpm.mx', 'name' => 'Op'])
        ->expectsQuestion('Contraseña (mínimo 10 caracteres, letras y números)', 'Segura12345')
        ->assertSuccessful();

    expect($op->fresh()->isAdmin())->toBeTrue()->and($op->fresh()->is_active)->toBeTrue();
});
