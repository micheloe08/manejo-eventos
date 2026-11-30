<?php

namespace Database\Factories;

use App\Domain\Registration\FolioGenerator;
use App\Models\Event;
use App\Models\Person;
use Illuminate\Database\Eloquent\Factories\Factory;

class TicketFactory extends Factory
{
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'person_id' => Person::factory(),
            'folio' => FolioGenerator::generate('TEST'),
            'full_name' => fake()->name(),
            'answers' => [],
            'source' => 'web',
            'dedupe_key' => null,
        ];
    }
}
