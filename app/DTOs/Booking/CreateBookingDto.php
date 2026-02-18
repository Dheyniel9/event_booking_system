<?php

namespace App\DTOs\Booking;

class CreateBookingDto
{
    public function __construct(
        public readonly int $ticketId,
        public readonly int $quantity,
    ) {
    }

    public static function fromRequest(array $data): self
    {
        return new self(
            ticketId: $data['ticket_id'],
            quantity: $data['quantity'],
        );
    }

    public function toArray(): array
    {
        return [
            'ticket_id' => $this->ticketId,
            'quantity' => $this->quantity,
        ];
    }
}
