<?php

use App\Models\User;

it('crear-admin rechaza contraseñas triviales', function (string $password) {
    $this->artisan('registro:crear-admin', ['email' => 'jefa@ejemplo.mx', 'name' => 'Jefa'])
        ->expectsQuestion('Contraseña (mínimo 10 caracteres, letras y números)', $password)
        ->assertFailed();

    expect(User::where('email', 'jefa@ejemplo.mx')->exists())->toBeFalse();
})->with(['password123', 'Password1234', 'aaaaaaaaA1', 'GpmRadio2026', 'aaaaaaaaa1']);

it('crear-admin acepta una contraseña robusta', function () {
    $this->artisan('registro:crear-admin', ['email' => 'jefa@ejemplo.mx', 'name' => 'Jefa'])
        ->expectsQuestion('Contraseña (mínimo 10 caracteres, letras y números)', 'Segura12345')
        ->assertSuccessful();

    expect(User::where('email', 'jefa@ejemplo.mx')->first()->isAdmin())->toBeTrue();
});
