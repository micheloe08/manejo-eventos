<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class SponsorFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => 'Patrocinador '.fake()->unique()->numberBetween(1, 99999)];
    }
}
