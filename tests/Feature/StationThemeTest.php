<?php

use App\Models\Event;
use App\Models\Station;
use Inertia\Testing\AssertableInertia as Assert;

it('entrega textOnPrimary calculado para la estación', function (string $primary, string $text) {
    Event::factory()->for(Station::factory()->state(['color_primary' => $primary]))->create();

    $this->get('/')->assertInertia(fn (Assert $p) => $p
        ->where('station.colorPrimary', $primary)
        ->where('station.textOnPrimary', $text));
})->with([
    'NRGY azul' => ['#1d1aa8', '#ffffff'],
    'amarillo' => ['#f5d90a', '#111111'],
]);
