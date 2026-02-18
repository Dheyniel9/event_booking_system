<?php

namespace Database\Factories;

use App\Models\Booking;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Payment>
 */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        $statuses = ['success', 'failed', 'refunded'];

        return [
            'booking_id' => Booking::factory(),
            'amount' => fake()->randomFloat(2, 20, 2500),
            'status' => fake()->randomElement($statuses),
        ];
    }
}
