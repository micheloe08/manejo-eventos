<?php

namespace Database\Seeders;

use App\Models\Station;
use Illuminate\Database\Seeder;

class StationSeeder extends Seeder
{
    public function run(): void
    {
        Station::updateOrCreate(['slug' => 'nrgy-881'], [
            'name' => 'NRGY 88.1 FM',
            'folio_prefix' => 'NRGY',
            'color_primary' => '#1d1aa8',
            'color_secondary' => '#e11d48',
        ]);

        Station::updateOrCreate(['slug' => 'la-mejor-1041'], [
            'name' => 'La Mejor 104.1 FM',
            'folio_prefix' => 'MEJOR',
            'color_primary' => '#c2410c',
            'color_secondary' => '#facc15',
        ]);
    }
}
