<?php

namespace App\Domain\Registration;

final readonly class LookupResult
{
    public function __construct(
        public string $status, // 'new' | 'known' | 'already_registered'
        public ?string $maskedName = null,
        public ?string $maskedFolio = null,
    ) {}

    /** @return array{status: string, maskedName: ?string, maskedFolio: ?string} */
    public function toArray(): array
    {
        return [
            'status' => $this->status,
            'maskedName' => $this->maskedName,
            'maskedFolio' => $this->maskedFolio,
        ];
    }
}
