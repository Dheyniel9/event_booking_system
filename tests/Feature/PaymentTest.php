<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Event;
use App\Models\Payment;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_make_payment_for_booking(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $organizer = User::factory()->organizer()->create();
        $event = Event::factory()->create(['created_by' => $organizer->id]);
        $ticket = Ticket::factory()->create([
            'event_id' => $event->id,
            'price' => 100,
        ]);

        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'ticket_id' => $ticket->id,
            'quantity' => 2,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($customer, 'sanctum')
            ->postJson("/api/v1/payment", [
                'booking_id' => $booking->id,
            ]);

        $response->assertStatus(201);

        $this->assertDatabaseHas('payments', [
            'booking_id' => $booking->id,
        ]);
    }

    public function test_payment_gateway_simulation_handles_success(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $organizer = User::factory()->organizer()->create();
        $event = Event::factory()->create(['created_by' => $organizer->id]);
        $ticket = Ticket::factory()->create([
            'event_id' => $event->id,
            'price' => 50,
        ]);

        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'ticket_id' => $ticket->id,
            'quantity' => 1,
            'status' => 'pending',
        ]);

        $this->actingAs($customer, 'sanctum')
            ->postJson("/api/v1/payment", [
                'booking_id' => $booking->id,
            ]);

        $payment = Payment::where('booking_id', $booking->id)->first();

        $this->assertContains($payment->status, ['success', 'failed']);
    }

    public function test_cannot_pay_for_already_paid_booking(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $organizer = User::factory()->organizer()->create();
        $event = Event::factory()->create(['created_by' => $organizer->id]);
        $ticket = Ticket::factory()->create([
            'event_id' => $event->id,
            'price' => 75,
        ]);

        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'ticket_id' => $ticket->id,
            'status' => 'pending',
        ]);

        Payment::factory()->create([
            'booking_id' => $booking->id,
            'status' => 'success',
        ]);

        $response = $this->actingAs($customer, 'sanctum')
            ->postJson("/api/v1/payment", [
                'booking_id' => $booking->id,
            ]);

        $response->assertStatus(400);
    }
}
