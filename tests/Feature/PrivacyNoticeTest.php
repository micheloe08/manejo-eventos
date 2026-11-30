<?php

use App\Models\Event;
use App\Models\Station;
use Inertia\Testing\AssertableInertia as Assert;

it('publica el aviso de privacidad de Grupo Promomedios GPM', function () {
    $res = $this->get('/aviso-de-privacidad')->assertOk();

    $res->assertInertia(fn (Assert $p) => $p->component('legal/privacy')
        ->where('site', 'gpmtuportal.com')
        ->where('siteUrl', 'https://gpmtuportal.com'));
    expect($res->getContent())->not->toContain('VIVA LA NOTICIA')->not->toContain('vivalanoticia');
});

it('sin PRIVACY_NOTICE_URL el registro enlaza al aviso propio', function () {
    config(['registro.privacy_notice_url' => null]);
    Event::factory()->for(Station::factory())->create(['slug' => 'rock-legends']);

    $this->get('/e/rock-legends')->assertInertia(fn (Assert $p) => $p
        ->where('privacyNoticeUrl', route('privacy')));
});

it('con PRIVACY_NOTICE_URL el registro enlaza a esa URL', function () {
    config(['registro.privacy_notice_url' => 'https://gpm.example/aviso']);
    Event::factory()->for(Station::factory())->create(['slug' => 'rock-legends']);

    $this->get('/e/rock-legends')->assertInertia(fn (Assert $p) => $p
        ->where('privacyNoticeUrl', 'https://gpm.example/aviso'));
});
