<?php

use App\Domain\Metrics\EventMetrics;
use App\Models\BlockedAttempt;
use App\Models\Event;
use App\Models\Person;
use App\Models\Ticket;
use Illuminate\Support\Carbon;

it('resume los indicadores de un evento', function () {
    $e = Event::factory()->create();
    $other = Event::factory()->create();
    $returning = Person::factory()->create(['promo_consent' => true]);
    Ticket::factory()->for($other)->for($returning)->create();

    Ticket::factory()->for($e)->for($returning)->create(['whatsapp_clicked_at' => now()]);
    Ticket::factory()->for($e)->count(2)->create();
    BlockedAttempt::create(['event_id' => $e->id, 'phone' => '+526670000001']);
    BlockedAttempt::create(['event_id' => $e->id, 'phone' => '+526670000002']);
    BlockedAttempt::create(['event_id' => $other->id, 'phone' => '+526670000003']);

    expect(EventMetrics::summary($e))->toBe([
        'tickets' => 3,
        'people' => 3,
        'blocked' => 2,
        'whatsapp_clicks' => 1,
        'promo_opt_in' => 1,
        'returning_people' => 1,
    ]);
});

it('agrupa por día en hora de Culiacán', function () {
    $e = Event::factory()->create();
    Ticket::factory()->for($e)->create(['created_at' => Carbon::parse('2026-11-24 05:30', 'UTC')->setTimezone('America/Mazatlan')]);
    Ticket::factory()->for($e)->create(['created_at' => Carbon::parse('2026-11-24 12:00', 'America/Mazatlan')]);
    BlockedAttempt::create(['event_id' => $e->id, 'phone' => '+526670000001', 'created_at' => Carbon::parse('2026-11-24 13:00', 'America/Mazatlan')]);

    expect(EventMetrics::perDay($e))->toBe([
        '2026-11-23' => ['new' => 1, 'blocked' => 0],
        '2026-11-24' => ['new' => 1, 'blocked' => 1],
    ]);
});

it('el dashboard muestra los indicadores del evento actual', function () {
    Filament\Facades\Filament::setCurrentPanel('admin');
    $this->actingAs(App\Models\User::factory()->create());
    $e = Event::factory()->create(['name' => 'Rock Legends']);
    Ticket::factory()->for($e)->count(2)->create();

    $this->get('/'.config('registro.panel_path'))->assertOk();
    Pest\Livewire\livewire(App\Filament\Widgets\EventStatsOverview::class, ['pageFilters' => ['event_id' => $e->id]])
        ->assertSee('Rock Legends')->assertSee('Personas únicas');
});
