<?php

use App\Support\Masker;

it('enmascara el nombre como nombre propio e inicial', function () {
    expect(Masker::name('JUAN carlos pérez lópez'))->toBe('Juan C.');
    expect(Masker::name('Ana'))->toBe('Ana');
    expect(Masker::name('  maría   ÁLVAREZ '))->toBe('María Á.');
});

it('enmascara el correo', function () {
    expect(Masker::email('Juanito@Gmail.com'))->toBe('j•••@gmail.com');
    expect(Masker::email(null))->toBeNull();
    expect(Masker::email('sinarroba'))->toBeNull();
});

it('enmascara el folio', function () {
    expect(Masker::folio('NRGY-7K4M-29QX'))->toBe('NRGY-••••-••QX');
    expect(Masker::folio('X'))->toBe('•••');
});
