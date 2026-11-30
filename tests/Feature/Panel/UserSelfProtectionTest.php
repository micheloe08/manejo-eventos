<?php

use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;

use function Pest\Livewire\livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($this->admin);
});

it('el admin ve rol y activo deshabilitados en su propia cuenta', function () {
    livewire(EditUser::class, ['record' => $this->admin->id])
        ->assertFormFieldDisabled('role')
        ->assertFormFieldDisabled('is_active');
});

it('intentar desactivarse o degradarse no cambia nada', function () {
    livewire(EditUser::class, ['record' => $this->admin->id])
        ->fillForm(['is_active' => false, 'role' => 'operator'])
        ->call('save');

    $fresh = $this->admin->fresh();
    expect($fresh->is_active)->toBeTrue()->and($fresh->isAdmin())->toBeTrue();
});

it('el admin no puede borrarse a sí mismo', function () {
    livewire(EditUser::class, ['record' => $this->admin->id])
        ->callAction(DeleteAction::class)
        ->assertNotified('No puedes borrar tu propia cuenta.');

    expect(User::find($this->admin->id))->not->toBeNull();
});

it('el admin sí puede degradar y borrar a otro admin', function () {
    $other = User::factory()->create(['role' => 'admin']);

    livewire(EditUser::class, ['record' => $other->id])
        ->assertFormFieldEnabled('role')
        ->assertFormFieldEnabled('is_active')
        ->callAction(DeleteAction::class);

    expect(User::find($other->id))->toBeNull();
});

it('editar a un operador sigue funcionando', function () {
    $op = User::factory()->create(['role' => 'operator']);

    livewire(EditUser::class, ['record' => $op->id])
        ->fillForm(['name' => 'Nuevo Nombre', 'is_active' => false])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($op->fresh()->name)->toBe('Nuevo Nombre')->and($op->fresh()->is_active)->toBeFalse();
});

it('el operador no gestiona usuarios', function () {
    $op = User::factory()->create(['role' => 'operator']);

    expect(\Illuminate\Support\Facades\Gate::forUser($op)->allows('viewAny', User::class))->toBeFalse()
        ->and(\Illuminate\Support\Facades\Gate::forUser($op)->allows('update', $this->admin))->toBeFalse();
});
