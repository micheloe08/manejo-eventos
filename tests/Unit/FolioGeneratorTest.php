<?php

use App\Domain\Registration\FolioGenerator;

it('genera folios con prefijo y alfabeto sin caracteres ambiguos', function () {
    expect(FolioGenerator::generate('NRGY'))
        ->toMatch('/^NRGY-[0-9A-HJKMNP-TV-Z]{4}-[0-9A-HJKMNP-TV-Z]{4}$/');
});

it('no repite folios en 500 generaciones', function () {
    $folios = collect(range(1, 500))->map(fn () => FolioGenerator::generate('NRGY'));
    expect($folios->unique())->toHaveCount(500);
});
