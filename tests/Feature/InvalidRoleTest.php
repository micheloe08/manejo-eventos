<?php

use App\Models\Event;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;

function userWithRawRole(string $role): User
{
    $u = User::factory()->create(['role' => 'operator']);
    DB::table('users')->where('id', $u->id)->update(['role' => $role]);

    return User::find($u->id);
}

it('un rol desconocido recibe 403 en el panel, no 500', function (string $role) {
    $this->actingAs(userWithRawRole($role))->get('/'.config('registro.panel_path'))->assertForbidden();
})->with(['superuser', '']);

it('un rol desconocido recibe 403 en la exportación', function () {
    $event = Event::factory()->create();

    $this->actingAs(userWithRawRole('superuser'))->get(route('panel.tickets.export', $event))->assertForbidden();
});

it('isAdmin y canAccessPanel no lanzan con rol inválido', function () {
    $u = userWithRawRole('superuser');

    expect($u->isAdmin())->toBeFalse()
        ->and($u->canAccessPanel(Filament::getPanel('admin')))->toBeFalse();
});
