<?php

namespace App\Domain\Metrics;

use App\Models\BlockedAttempt;
use App\Models\Event;
use App\Models\Person;
use App\Models\Ticket;

final class EventMetrics
{
    /** @return array{tickets:int, people:int, blocked:int, whatsapp_clicks:int, promo_opt_in:int, returning_people:int} */
    public static function summary(Event $e): array
    {
        $tickets = Ticket::where('event_id', $e->id);
        $personIds = (clone $tickets)->distinct()->pluck('person_id');

        return [
            'tickets' => (clone $tickets)->count(),
            'people' => $personIds->count(),
            'blocked' => BlockedAttempt::where('event_id', $e->id)->count(),
            'whatsapp_clicks' => (clone $tickets)->whereNotNull('whatsapp_clicked_at')->count(),
            'promo_opt_in' => Person::whereIn('id', $personIds)->where('promo_consent', true)->count(),
            'returning_people' => Ticket::whereIn('person_id', $personIds)->where('event_id', '!=', $e->id)->distinct()->count('person_id'),
        ];
    }

    /**
     * Registros nuevos e intentos bloqueados por día (fechas en la zona horaria de la app).
     *
     * @return array<string, array{new:int, blocked:int}>
     */
    public static function perDay(Event $e): array
    {
        $days = [];

        foreach (Ticket::where('event_id', $e->id)->pluck('created_at') as $at) {
            $days[$at->format('Y-m-d')]['new'] = ($days[$at->format('Y-m-d')]['new'] ?? 0) + 1;
        }

        foreach (BlockedAttempt::where('event_id', $e->id)->pluck('created_at') as $at) {
            $d = \Illuminate\Support\Carbon::parse($at)->format('Y-m-d');
            $days[$d]['blocked'] = ($days[$d]['blocked'] ?? 0) + 1;
        }

        ksort($days);

        return array_map(fn ($v) => ['new' => $v['new'] ?? 0, 'blocked' => $v['blocked'] ?? 0], $days);
    }
}
