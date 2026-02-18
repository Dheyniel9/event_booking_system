<?php

namespace Database\Factories;

use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Ticket>
 */
class TicketFactory extends Factory
{
    public function definition(): array
    {
        $types = ['VIP', 'Standard', 'Premium', 'Economy'];

        return [
            'type' => fake()->randomElement($types),
            'price' => fake()->randomFloat(2, 20, 500),
            'quantity' => fake()->numberBetween(10, 200),
            'event_id' => Event::factory(),
        ];
    }
}
