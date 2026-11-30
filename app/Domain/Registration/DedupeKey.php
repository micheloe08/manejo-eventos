<?php

namespace App\Domain\Registration;

use App\Enums\DuplicateRule;
use App\Models\Event;

final class DedupeKey
{
    public static function for(Event $event, string $phone, ?int $sponsorId): ?string
    {
        return match ($event->duplicate_rule) {
            DuplicateRule::Off => null,
            DuplicateRule::PerEvent => $phone,
            DuplicateRule::PerSponsor => $phone.'|'.($sponsorId ?? 0),
        };
    }
}
