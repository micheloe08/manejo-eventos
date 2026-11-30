<?php

namespace App\Filament\Resources\Tickets\Pages;

use App\Domain\Registration\RegistrationData;
use App\Domain\Registration\RegistrationResult;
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
        try {
            $result = $this->register($data);
        } catch (ValidationException $e) {
            // El servicio usa las claves del registro público; el formulario del panel vive en data.*.
            $map = ['full_name' => 'data.full_name', 'privacy' => 'data.privacy_by_phone', 'phone' => 'data.phone'];

            throw ValidationException::withMessages(collect($e->errors())
                ->mapWithKeys(fn ($messages, $key) => [$map[$key] ?? 'data.'.$key => $messages])->all());
        }

        if ($result->status === 'duplicate') {
            throw ValidationException::withMessages(['data.phone' => "Este número ya está registrado en este evento (folio {$result->maskedExistingFolio})."]);
        }

        return $result->ticket;
    }

    private function register(array $data): RegistrationResult
    {
        return app(RegistrationService::class)->register(Event::findOrFail($data['event_id']), new RegistrationData(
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
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
