<?php

use App\Support\Color;

it('elige texto legible sobre el color de la estación', function () {
    expect(Color::readableTextOn('#1d1aa8'))->toBe('#ffffff');
    expect(Color::readableTextOn('#f5d90a'))->toBe('#111111');
    expect(Color::readableTextOn('#FFFFFF'))->toBe('#111111');
    expect(Color::readableTextOn('#000'))->toBe('#ffffff');
});
