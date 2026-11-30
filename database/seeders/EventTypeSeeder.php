<?php

namespace Database\Seeders;

use App\Models\EventType;
use Illuminate\Database\Seeder;

class EventTypeSeeder extends Seeder
{
    public function run(): void
    {
        EventType::updateOrCreate(['slug' => 'tributo-musical'], [
            'name' => 'Tributo musical',
            'default_duplicate_rule' => 'per_event',
            'default_questions' => [
                ['key' => 'red_social', 'label' => 'Usuario de red social', 'type' => 'short_text', 'required' => false, 'options' => null, 'help_text' => 'Instagram, Facebook o TikTok'],
            ],
        ]);
    }
}
