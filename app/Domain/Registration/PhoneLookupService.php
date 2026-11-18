<?php

namespace App\Domain\Registration;

use App\Models\Event;
use App\Models\Person;
use App\Models\Ticket;
use App\Support\Masker;

final class PhoneLookupService
{
    public function lookup(Event $event, string $normalizedPhone): LookupResult
    {
        $dedupeKey = DedupeKey::for($event, $normalizedPhone, null);

        // Con per_sponsor la llave depende del patrocinador; en v0 el público no elige patrocinador.
        if ($dedupeKey !== null && $ticket = Ticket::where('event_id', $event->id)->where('dedupe_key', $dedupeKey)->first()) {
            return new LookupResult('already_registered', maskedFolio: Masker::folio($ticket->folio));
        }

        $person = Person::where('phone', $normalizedPhone)->first();

        if ($person === null || $person->full_name === null) {
            return new LookupResult('new');
        }

        return new LookupResult('known', Masker::name($person->full_name), Masker::email($person->email));
    }
}
