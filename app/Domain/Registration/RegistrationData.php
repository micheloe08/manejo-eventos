<?php

namespace App\Domain\Registration;

use App\Enums\TicketSource;

final readonly class RegistrationData
{
    /**
     * @param  string  $phone  Celular ya normalizado (+52XXXXXXXXXX).
     * @param  array<string, mixed>  $answers
     * @param  string  $consentChannel  web|phone|import
     */
    public function __construct(
        public string $phone,
        public ?string $fullName,
        public ?string $email,
        public array $answers,
        public bool $privacyAccepted,
        public bool $promoConsent,
        public TicketSource $source,
        public ?int $sponsorId = null,
        public string $consentChannel = 'web',
        public ?int $createdByUserId = null,
        public ?string $ip = null,
        public ?string $userAgent = null,
    ) {}

    /** Solo para pruebas: valores válidos por defecto. */
    public static function fake(array $overrides = []): self
    {
        return new self(...array_merge([
            'phone' => '+526671234567',
            'fullName' => 'Persona Prueba',
            'email' => null,
            'answers' => [],
            'privacyAccepted' => true,
            'promoConsent' => false,
            'source' => TicketSource::Web,
        ], $overrides));
    }
}
