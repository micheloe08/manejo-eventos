<?php

namespace App\Http\Controllers\Public;

use App\Domain\Registration\RegistrationData;
use App\Domain\Registration\RegistrationService;
use App\Enums\TicketSource;
use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;

class RegisterController extends Controller
{
    public function __invoke(RegisterRequest $request, Event $event, RegistrationService $service): RedirectResponse
    {
        abort_unless($event->is_published, 404);

        $result = $service->register($event, new RegistrationData(
            phone: $request->normalizedPhone(),
            fullName: $request->input('full_name'),
            email: $request->input('email'),
            answers: $request->validated('answers') ?? [],
            privacyAccepted: $request->boolean('privacy'),
            promoConsent: $request->boolean('promo'),
            source: TicketSource::Web,
            consentChannel: 'web',
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        ));

        if ($result->status === 'duplicate') {
            return back()->withErrors(['phone' => 'Este número ya está registrado en este evento'])
                ->with('maskedFolio', $result->maskedExistingFolio);
        }

        return redirect()->route('event.ticket', [$event, $result->ticket]);
    }
}
