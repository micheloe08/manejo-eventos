<?php

it('robots.txt permite indexar lo público sin delatar el panel', function () {
    $robots = file_get_contents(public_path('robots.txt'));

    expect($robots)->toContain('User-agent: *')
        ->not->toContain(config('registro.panel_path'))
        ->not->toContain('Disallow: /'.PHP_EOL);
});
