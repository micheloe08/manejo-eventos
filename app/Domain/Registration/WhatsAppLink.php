<?php

namespace App\Domain\Registration;

use App\Models\Ticket;

final class WhatsAppLink
{
    public static function for(Ticket $ticket, ?string $displayName = null): ?string
    {
        $event = $ticket->event;
        $number = $event->whatsapp_number ?: $event->station->whatsapp_number;

        if (! $number) {
            return null;
        }

        $template = $event->whatsapp_template ?: config('registro.default_whatsapp_template');

        $text = strtr($template, [
            '{nombre}' => $displayName ?? $ticket->full_name,
            '{nombre_evento}' => $event->name,
            '{folio}' => $ticket->folio,
            '{fecha}' => $event->event_date?->format('d/m/Y') ?? '',
            '{patrocinador}' => $ticket->sponsor?->name ?? '',
        ]);

        return 'https://wa.me/'.ltrim($number, '+').'?text='.rawurlencode($text);
    }
}
