<?php

namespace App\DTOs\Event;

class CreateEventDto
{
    public function __construct(
        public readonly string $title,
        public readonly string $description,
        public readonly string $date,
        public readonly string $location,
    ) {
    }

    public static function fromRequest(array $data): self
    {
        return new self(
            title: $data['title'],
            description: $data['description'],
            date: $data['date'],
            location: $data['location'],
        );
    }

    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'description' => $this->description,
            'date' => $this->date,
            'location' => $this->location,
        ];
    }
}
