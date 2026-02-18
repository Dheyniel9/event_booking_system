<?php

namespace App\DTOs\Ticket;

class CreateTicketDto
{
    public function __construct(
        public readonly string $type,
        public readonly float $price,
        public readonly int $quantity,
        public readonly int $eventId,
    ) {
    }

    public static function fromRequest(array $data): self
    {
        return new self(
            type: $data['type'],
            price: $data['price'],
            quantity: $data['quantity'],
            eventId: $data['event_id'],
        );
    }

    public function toArray(): array
    {
        return [
            'type' => $this->type,
            'price' => $this->price,
            'quantity' => $this->quantity,
            'event_id' => $this->eventId,
        ];
    }
}
