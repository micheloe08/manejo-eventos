<?php

namespace App\Http\Controllers\Public;

use App\Domain\Registration\WhatsAppLink;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Ticket;
use App\Support\Color;
use App\Support\Masker;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class EventPageController extends Controller
{
    public function home(): Response
    {
        $event = Event::current();

        return $event ? $this->render($event) : Inertia::render('event/empty');
    }

    public function show(Event $event): Response
    {
        abort_unless($event->is_published, 404);

        return $this->render($event);
    }

    public function confirmation(Event $event, Ticket $ticket): Response
    {
        abort_unless($ticket->event_id === $event->id, 404);

        $ticket->load('event.station', 'sponsor');

        $typedHere = in_array($ticket->uuid, session('typed_name_tickets', []), true);
        $displayName = $typedHere ? $ticket->full_name : Masker::name($ticket->full_name);

        return Inertia::render('event/confirmation', [
            'event' => self::eventProps($event),
            'station' => self::stationProps($event),
            'ticket' => [
                'uuid' => $ticket->uuid,
                'folio' => $ticket->folio,
                'fullName' => $displayName,
                'createdAt' => $ticket->created_at->toIso8601String(),
            ],
            'whatsappUrl' => WhatsAppLink::for($ticket, $displayName),
        ])->withViewData(['meta' => self::meta($event)]);
    }

    public function privacy(): Response
    {
        return Inertia::render('legal/privacy', [
            'site' => preg_replace('/^www\./', '', (string) parse_url(config('registro.brand_site_url'), PHP_URL_HOST)),
            'siteUrl' => rtrim(config('registro.brand_site_url'), '/'),
        ])->withViewData(['meta' => [
            'title' => 'Aviso de privacidad · Grupo Promomedios GPM',
            'description' => 'Aviso de privacidad de Grupo Promomedios GPM.',
            'image' => null,
        ]]);
    }

    private function render(Event $event): Response
    {
        return Inertia::render('event/show', [
            'event' => self::eventProps($event),
            'station' => self::stationProps($event),
            'questions' => $event->questions()->get()->map(fn ($q) => [
                'key' => $q->key,
                'label' => $q->label,
                'type' => $q->type->value,
                'required' => $q->required,
                'options' => $q->options ?? [],
                'helpText' => $q->help_text,
            ])->values(),
            'privacyNoticeUrl' => config('registro.privacy_notice_url') ?: route('privacy'),
        ])->withViewData(['meta' => self::meta($event)]);
    }

    public static function eventProps(Event $event): array
    {
        return [
            'slug' => $event->slug,
            'name' => $event->name,
            'description' => $event->description,
            'imageUrl' => $event->image_path ? Storage::disk('public')->url($event->image_path) : null,
            'eventDate' => $event->event_date?->toIso8601String(),
            'state' => $event->registrationState(),
            'opensAt' => $event->registration_opens_at->toIso8601String(),
            'closesAt' => $event->registration_closes_at->toIso8601String(),
        ];
    }

    public static function stationProps(Event $event): array
    {
        $s = $event->station;

        return [
            'name' => $s->name,
            'logoUrl' => $s->logo_path ? Storage::disk('public')->url($s->logo_path) : null,
            'colorPrimary' => $s->color_primary,
            'colorSecondary' => $s->color_secondary,
            'textOnPrimary' => Color::readableTextOn($s->color_primary),
        ];
    }

    private static function meta(Event $event): array
    {
        return [
            'title' => $event->name.' · '.$event->station->name,
            'description' => $event->description ?: 'Regístrate a '.$event->name,
            'image' => $event->image_path ? Storage::disk('public')->url($event->image_path) : null,
        ];
    }
}
