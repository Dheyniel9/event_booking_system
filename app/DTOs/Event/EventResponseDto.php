<?php

namespace App\DTOs\Event;

use App\Models\Event;

class EventResponseDto
{
    public function __construct(
        public readonly int $id,
        public readonly string $title,
        public readonly string $description,
        public readonly string $date,
        public readonly string $location,
        public readonly int $createdBy,
        public readonly string $createdAt,
        public readonly string $updatedAt,
        public readonly ?array $tickets = null,
    ) {
    }

    public static function fromModel(Event $event, bool $includeTickets = false): self
    {
        $tickets = null;
        if ($includeTickets && $event->relationLoaded('tickets')) {
            $tickets = $event->tickets->map(fn($ticket) => [
                'id' => $ticket->id,
                'type' => $ticket->type,
                'price' => $ticket->price,
                'quantity' => $ticket->quantity,
            ])->toArray();
        }

        return new self(
            id: $event->id,
            title: $event->title,
            description: $event->description,
            date: $event->date->toIso8601String(),
            location: $event->location,
            createdBy: $event->created_by,
            createdAt: $event->created_at->toIso8601String(),
            updatedAt: $event->updated_at->toIso8601String(),
            tickets: $tickets,
        );
    }

    public function toArray(): array
    {
        $data = [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'date' => $this->date,
            'location' => $this->location,
            'created_by' => $this->createdBy,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];

        if ($this->tickets !== null) {
            $data['tickets'] = $this->tickets;
        }

        return $data;
    }
}
