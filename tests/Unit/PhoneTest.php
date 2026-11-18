<?php

use App\Support\Phone;

it('normaliza variantes mexicanas', function (string $raw) {
    expect(Phone::normalize($raw))->toBe('+526671234567');
})->with([
    '6671234567', '667 123 4567', '(667) 123-45-67', '+52 667 123 4567', '526671234567',
    '+5216671234567', '0446671234567', '0456671234567', ' 667-123-4567 ',
]);

it('rechaza longitudes inválidas', function (?string $raw) {
    expect(Phone::normalize($raw))->toBeNull();
})->with(['667123456', '66712345678', '', null, 'abc', '+1 667 123 4567']);

it('rechaza números de 10 dígitos que empiezan con 0 o 1', function (string $raw) {
    expect(Phone::normalize($raw))->toBeNull();
})->with(['0446671234', '1234567890', '0667123456']);
