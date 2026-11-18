<?php

namespace App\Filament\Resources\Tickets\Pages;

use App\Domain\Registration\RegistrationData;
use App\Domain\Registration\RegistrationService;
use App\Enums\TicketSource;
use App\Filament\Resources\Tickets\TicketResource;
use App\Models\Event;
use App\Support\Phone;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreateTicket extends CreateRecord
{
    protected static string $resource = TicketResource::class;

    protected static bool $canCreateAnother = false;

    protected function handleRecordCreation(array $data): Model
    {
        $result = app(RegistrationService::class)->register(Event::findOrFail($data['event_id']), new RegistrationData(
            phone: Phone::normalize($data['phone']),
            fullName: $data['full_name'] ?? null,
            email: $data['email'] ?? null,
            answers: $data['answers'] ?? [],
            privacyAccepted: (bool) $data['privacy_by_phone'],
            promoConsent: (bool) ($data['promo'] ?? false),
            source: TicketSource::Panel,
            sponsorId: $data['sponsor_id'] ?? null,
            consentChannel: 'phone',
            createdByUserId: auth()->id(),
        ));

        if ($result->status === 'duplicate') {
            throw ValidationException::withMessages(['data.phone' => "Este número ya está registrado en este evento (folio {$result->maskedExistingFolio})."]);
        }

        return $result->ticket;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
