<?php

use App\Models\Event;
use App\Models\Ticket;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;

it('impide dos boletos con la misma dedupe_key en un evento', function () {
    $e = Event::factory()->create();
    Ticket::factory()->for($e)->create(['dedupe_key' => '+526671234567']);

    expect(fn () => Ticket::factory()->for($e)->create(['dedupe_key' => '+526671234567']))
        ->toThrow(UniqueConstraintViolationException::class);
});

it('permite la misma dedupe_key en eventos distintos', function () {
    Ticket::factory()->create(['dedupe_key' => '+526671234567']);
    Ticket::factory()->create(['dedupe_key' => '+526671234567']);

    expect(Ticket::count())->toBe(2);
});

it('permite varias dedupe_key nulas', function () {
    $e = Event::factory()->create();
    Ticket::factory()->for($e)->count(2)->create(['dedupe_key' => null]);

    expect($e->tickets()->count())->toBe(2);
});

it('calcula el estado del periodo en hora de Culiacán', function () {
    $e = Event::factory()->create([
        'registration_opens_at' => '2026-11-23 09:00',
        'registration_closes_at' => '2027-01-22 23:59',
    ]);

    expect($e->registrationState(Carbon::parse('2026-11-23 08:59', 'America/Mazatlan')))->toBe('upcoming');
    expect($e->registrationState(Carbon::parse('2026-11-23 09:00', 'America/Mazatlan')))->toBe('open');
    expect($e->registrationState(Carbon::parse('2027-01-23 00:00', 'America/Mazatlan')))->toBe('closed');
});

it('Event::current devuelve el abierto, si no el próximo publicado', function () {
    $now = Carbon::parse('2026-12-01 12:00', 'America/Mazatlan');
    Event::factory()->create(['is_published' => true, 'registration_opens_at' => '2026-10-01', 'registration_closes_at' => '2026-10-31']);
    $next = Event::factory()->create(['is_published' => true, 'registration_opens_at' => '2027-02-01', 'registration_closes_at' => '2027-02-10']);
    Event::factory()->create(['is_published' => false, 'registration_opens_at' => '2026-11-01', 'registration_closes_at' => '2026-12-31']);

    expect(Event::current($now)?->id)->toBe($next->id);

    $open = Event::factory()->create(['is_published' => true, 'registration_opens_at' => '2026-11-23', 'registration_closes_at' => '2027-01-22']);
    expect(Event::current($now)?->id)->toBe($open->id);
});

it('questions() excluye archivadas y ordena por sort', function () {
    $e = Event::factory()->create();
    $e->allQuestions()->create(['key' => 'b', 'label' => 'B', 'type' => 'short_text', 'sort' => 2]);
    $e->allQuestions()->create(['key' => 'a', 'label' => 'A', 'type' => 'short_text', 'sort' => 1]);
    $e->allQuestions()->create(['key' => 'z', 'label' => 'Z', 'type' => 'short_text', 'sort' => 0, 'archived_at' => now()]);

    expect($e->questions()->pluck('key')->all())->toBe(['a', 'b']);
    expect($e->allQuestions()->count())->toBe(3);
});
