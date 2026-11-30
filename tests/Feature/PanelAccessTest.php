<?php

it('sirve el login del panel en la ruta oculta', function () {
    $this->get('/'.config('registro.panel_path').'/login')->assertOk();
});

it('no expone /admin', function () {
    $this->get('/admin')->assertNotFound();
    $this->get('/admin/login')->assertNotFound();
});

it('marca el panel como noindex', function () {
    $this->get('/'.config('registro.panel_path').'/login')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
});

it('no expone el registro ni el login del starter kit', function () {
    $this->get('/register')->assertNotFound();
    $this->get('/login')->assertNotFound();
    $this->get('/dashboard')->assertNotFound();
});
