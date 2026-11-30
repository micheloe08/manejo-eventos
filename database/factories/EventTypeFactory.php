<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class EventTypeFactory extends Factory
{
    public function definition(): array
    {
        $name = 'Tipo '.fake()->unique()->word();

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::random(4),
            'default_duplicate_rule' => 'per_event',
            'default_questions' => [],
        ];
    }
}
