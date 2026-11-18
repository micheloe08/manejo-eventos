<?php

namespace Database\Factories;

use App\Models\EventType;
use App\Models\Station;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class EventFactory extends Factory
{
    public function definition(): array
    {
        $name = 'Evento '.fake()->unique()->numberBetween(1, 99999);

        return [
            'station_id' => Station::factory(),
            'event_type_id' => EventType::factory(),
            'name' => $name,
            'slug' => Str::slug($name),
            'event_date' => now()->addMonths(2),
            'registration_opens_at' => now()->subDay(),
            'registration_closes_at' => now()->addMonth(),
            'is_published' => true,
            'duplicate_rule' => 'per_event',
            'whatsapp_template' => config('registro.default_whatsapp_template'),
        ];
    }

    public function upcoming(): static
    {
        return $this->state(['registration_opens_at' => now()->addDays(3), 'registration_closes_at' => now()->addMonth()]);
    }

    public function closed(): static
    {
        return $this->state(['registration_opens_at' => now()->subMonth(), 'registration_closes_at' => now()->subDay()]);
    }
}
