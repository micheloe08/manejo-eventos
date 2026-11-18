<?php

use App\Models\EventType;
use App\Models\Station;

it('siembra NRGY, La Mejor y el tipo Tributo musical', function () {
    $this->seed();
    $this->seed(); // idempotente

    expect(Station::pluck('folio_prefix')->sort()->values()->all())->toBe(['MEJOR', 'NRGY']);
    expect(EventType::where('slug', 'tributo-musical')->first()->default_questions[0]['key'])->toBe('red_social');
});
