<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class StationFactory extends Factory
{
    public function definition(): array
    {
        $name = 'Estación '.fake()->unique()->numberBetween(100, 999);

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'folio_prefix' => strtoupper(Str::random(4)),
            'color_primary' => '#1d1aa8',
            'color_secondary' => '#e11d48',
            'whatsapp_number' => '+526671112233',
        ];
    }
}
