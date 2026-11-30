<?php

use App\Models\Person;
use Illuminate\Support\Facades\DB;

function migracionHistorica(): object
{
    return require database_path('migrations/2026_11_18_000100_import_consents_to_historical.php');
}

it('convierte a registro histórico solo los avisos de privacidad del importador', function () {
    $p = Person::factory()->create();
    DB::table('consent_logs')->insert([
        ['person_id' => $p->id, 'type' => 'privacy', 'notice_version' => 'importado-2025', 'channel' => 'import'],
        ['person_id' => $p->id, 'type' => 'privacy', 'notice_version' => '2026-11', 'channel' => 'web'],
        ['person_id' => $p->id, 'type' => 'promo_in', 'notice_version' => '2026-11', 'channel' => 'web'],
    ]);

    migracionHistorica()->up();

    expect(DB::table('consent_logs')->where('channel', 'import')->value('type'))->toBe('historical')
        ->and(DB::table('consent_logs')->where('channel', 'web')->pluck('type')->sort()->values()->all())->toBe(['privacy', 'promo_in']);

    migracionHistorica()->down();
    expect(DB::table('consent_logs')->where('channel', 'import')->value('type'))->toBe('privacy');
});
