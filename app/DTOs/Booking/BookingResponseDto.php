<?php

namespace App\DTOs\Booking;

use App\Models\Booking;

class BookingResponseDto
{
    public function __construct(
        public readonly int $id,
        public readonly int $userId,
        public readonly int $ticketId,
        public readonly int $quantity,
        public readonly string $status,
        public readonly string $createdAt,
        public readonly string $updatedAt,
        public readonly ?array $ticket = null,
    ) {
    }

    public static function fromModel(Booking $booking, bool $includeTicket = false): self
    {
        $ticket = null;
        if ($includeTicket && $booking->relationLoaded('ticket')) {
            $booking->load('ticket.event');
            $ticket = [
                'id' => $booking->ticket->id,
                'type' => $booking->ticket->type,
                'price' => $booking->ticket->price,
                'event' => [
                    'id' => $booking->ticket->event->id,
                    'title' => $booking->ticket->event->title,
                    'date' => $booking->ticket->event->date->toIso8601String(),
                    'location' => $booking->ticket->event->location,
                ],
            ];
        }

        return new self(
            id: $booking->id,
            userId: $booking->user_id,
            ticketId: $booking->ticket_id,
            quantity: $booking->quantity,
            status: $booking->status,
            createdAt: $booking->created_at->toIso8601String(),
            updatedAt: $booking->updated_at->toIso8601String(),
            ticket: $ticket,
        );
    }

    public function toArray(): array
    {
        $data = [
            'id' => $this->id,
            'user_id' => $this->userId,
            'ticket_id' => $this->ticketId,
            'quantity' => $this->quantity,
            'status' => $this->status,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];

        if ($this->ticket !== null) {
            $data['ticket'] = $this->ticket;
        }

        return $data;
    }
}
