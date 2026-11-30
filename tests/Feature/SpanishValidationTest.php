<?php

use App\Models\Event;
use App\Models\Station;
use Illuminate\Support\Arr;

it('muestra la validación del registro en español', function () {
    Event::factory()->for(Station::factory())->create(['slug' => 'rock-legends']);

    $this->post('/e/rock-legends/registro', [
        'phone' => '6671234567', 'full_name' => 'ab', 'email' => 'no-es-correo',
        'answers' => [], 'privacy' => true, 'promo' => false, 'website' => '',
    ])->assertSessionHasErrors([
        'email' => 'El campo correo debe ser un correo electrónico válido.',
        'full_name' => 'El campo nombre completo debe tener al menos 3 caracteres.',
    ]);
});

it('traduce todas las claves de validación del framework', function () {
    $en = require base_path('vendor/laravel/framework/src/Illuminate/Translation/lang/en/validation.php');
    $es = require lang_path('es/validation.php');
    unset($en['custom'], $en['attributes'], $es['custom'], $es['attributes']);

    expect(array_keys(array_diff_key(Arr::dot($en), Arr::dot($es))))->toBe([]);
});

it('el panel de Filament sigue en español', function () {
    app()->setLocale('es');

    expect(__('filament-panels::auth/pages/login.form.email.label'))->toBe('Correo electrónico');
});
