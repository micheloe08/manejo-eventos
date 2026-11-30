<?php

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;

use function Pest\Livewire\livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->actingAs(User::factory()->create(['role' => 'admin']));
});

it('la lista de usuarios no truena si un usuario tiene un rol inválido en la base', function () {
    $raro = User::factory()->create(['name' => 'Usuario Raro']);
    DB::table('users')->where('id', $raro->id)->update(['role' => 'superuser']);

    livewire(ListUsers::class)->assertOk()->assertSee('Usuario Raro')->assertSee('Rol inválido');
});

it('el alta de usuario en el panel rechaza contraseñas fáciles', function () {
    livewire(CreateUser::class)
        ->fillForm(['name' => 'Nuevo', 'email' => 'nuevo@gpm.mx', 'role' => 'operator', 'is_active' => true, 'password' => 'password123'])
        ->call('create')
        ->assertHasFormErrors(['password']);

    expect(User::where('email', 'nuevo@gpm.mx')->exists())->toBeFalse();
});

it('el alta de usuario acepta una contraseña robusta', function () {
    livewire(CreateUser::class)
        ->fillForm(['name' => 'Nuevo', 'email' => 'nuevo@gpm.mx', 'role' => 'operator', 'is_active' => true, 'password' => 'Segura12345'])
        ->call('create')
        ->assertHasNoFormErrors();
});
