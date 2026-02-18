<?php

namespace App\DTOs\Payment;

class CreatePaymentDto
{
    public function __construct(
        public readonly int $bookingId,
    ) {
    }

    public static function fromRequest(array $data): self
    {
        return new self(
            bookingId: $data['booking_id'],
        );
    }

    public function toArray(): array
    {
        return [
            'booking_id' => $this->bookingId,
        ];
    }
}
