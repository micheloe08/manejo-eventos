<?php

namespace App\Domain\Registration;

use App\Models\Ticket;

final readonly class RegistrationResult
{
    public function __construct(
        public string $status, // 'created' | 'duplicate'
        public ?Ticket $ticket = null,
        public ?string $maskedExistingFolio = null,
    ) {}

    public static function created(Ticket $ticket): self
    {
        return new self('created', $ticket);
    }

    public static function duplicate(?string $maskedFolio): self
    {
        return new self('duplicate', null, $maskedFolio);
    }
}
