<?php

namespace App\Domain\Registration;

use App\Enums\ConsentType;
use App\Models\BlockedAttempt;
use App\Models\ConsentLog;
use App\Models\Event;
use App\Models\Person;
use App\Models\Ticket;
use App\Support\Masker;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RegistrationService
{
    private const FOLIO_ATTEMPTS = 5;

    // Dos altas simultáneas de un celular nuevo pueden chocar (deadlock 1213 en InnoDB); Laravel reintenta.
    private const TRANSACTION_ATTEMPTS = 3;

    public function register(Event $event, RegistrationData $data): RegistrationResult
    {
        if (! $data->privacyAccepted) {
            throw ValidationException::withMessages(['privacy' => 'Debes aceptar el aviso de privacidad.']);
        }

        $email = self::normalizeEmail($data->email);
        $fullName = self::clean($data->fullName);

        return DB::transaction(function () use ($event, $data, $email, $fullName) {
            $person = $this->resolvePerson($data->phone, $fullName, $email);
            $dedupeKey = DedupeKey::for($event, $data->phone, $data->sponsorId);

            if ($dedupeKey !== null && ($existing = $this->existingTicket($event, $dedupeKey))) {
                return $this->blocked($event, $person, $data->phone, $existing);
            }

            $ticket = $this->insertTicket($event, $person, $data, $dedupeKey, $fullName, $email);

            if ($ticket === null) {
                return $this->blocked($event, $person, $data->phone, $this->existingTicket($event, $dedupeKey));
            }

            $this->logConsents($event, $person, $data);

            return RegistrationResult::created($ticket);
        }, self::TRANSACTION_ATTEMPTS);
    }

    private function resolvePerson(string $phone, ?string $fullName, ?string $email): Person
    {
        $person = Person::where('phone', $phone)->lockForUpdate()->first();

        if ($person === null) {
            if ($fullName === null) {
                throw ValidationException::withMessages(['full_name' => 'Escribe tu nombre completo.']);
            }

            try {
                return Person::create(['phone' => $phone, 'full_name' => $fullName, 'email' => $email]);
            } catch (UniqueConstraintViolationException) {
                $person = Person::where('phone', $phone)->lockForUpdate()->firstOrFail();
            }
        }

        // Desde la web solo se llenan datos vacíos: nunca se sobrescribe a una persona existente.
        $person->full_name ??= $fullName;
        $person->email ??= $email;
        $person->save();

        return $person;
    }

    private function insertTicket(Event $event, Person $person, RegistrationData $data, ?string $dedupeKey, ?string $fullName, ?string $email): ?Ticket
    {
        $prefix = $event->station->folio_prefix;

        for ($i = 0; $i < self::FOLIO_ATTEMPTS; $i++) {
            try {
                return Ticket::create([
                    'event_id' => $event->id,
                    'person_id' => $person->id,
                    'sponsor_id' => $data->sponsorId,
                    'folio' => FolioGenerator::generate($prefix),
                    'full_name' => $fullName ?? $person->full_name,
                    'email' => $email ?? $person->email,
                    'answers' => $this->filterAnswers($event, $data->answers),
                    'source' => $data->source,
                    'dedupe_key' => $dedupeKey,
                    'created_by_user_id' => $data->createdByUserId,
                    'ip' => $data->ip,
                    'user_agent' => $data->userAgent ? mb_substr($data->userAgent, 0, 255) : null,
                ]);
            } catch (UniqueConstraintViolationException $e) {
                // Si ya existe el boleto de esta persona, fue un registro concurrente; si no, chocó el folio y se reintenta.
                if ($dedupeKey !== null && $this->existingTicket($event, $dedupeKey)) {
                    return null;
                }
            }
        }

        throw new \RuntimeException('No se pudo generar un folio único.');
    }

    private function existingTicket(Event $event, ?string $dedupeKey): ?Ticket
    {
        return $dedupeKey === null ? null
            : Ticket::where('event_id', $event->id)->where('dedupe_key', $dedupeKey)->first();
    }

    private function blocked(Event $event, Person $person, string $phone, ?Ticket $existing): RegistrationResult
    {
        BlockedAttempt::create(['event_id' => $event->id, 'person_id' => $person->id, 'phone' => $phone]);

        return RegistrationResult::duplicate($existing ? Masker::folio($existing->folio) : null);
    }

    /** @return array<string, mixed> */
    private function filterAnswers(Event $event, array $answers): array
    {
        $keys = $event->questions()->pluck('key')->all();

        return array_intersect_key($answers, array_flip($keys));
    }

    private function logConsents(Event $event, Person $person, RegistrationData $data): void
    {
        $base = [
            'person_id' => $person->id,
            'event_id' => $event->id,
            'notice_version' => config('registro.privacy_notice_version'),
            'channel' => $data->consentChannel,
        ];

        ConsentLog::create($base + ['type' => ConsentType::Privacy]);

        if ($data->promoConsent) {
            ConsentLog::create($base + ['type' => ConsentType::PromoIn]);
            $person->forceFill(['promo_consent' => true, 'promo_consent_at' => now()])->save();
        }
    }

    public static function normalizeEmail(?string $email): ?string
    {
        $email = $email === null ? null : mb_strtolower(trim($email));

        return $email !== null && filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
    }

    private static function clean(?string $value): ?string
    {
        $value = $value === null ? null : trim(preg_replace('/\s+/u', ' ', $value));

        return $value === '' ? null : $value;
    }
}
