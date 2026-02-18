<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Event;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_create_booking(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $organizer = User::factory()->organizer()->create();
        $event = Event::factory()->create(['created_by' => $organizer->id]);
        $ticket = Ticket::factory()->create([
            'event_id' => $event->id,
            'quantity' => 100,
        ]);

        $response = $this->actingAs($customer, 'sanctum')
            ->postJson("/api/v1/booking", [
                'ticket_id' => $ticket->id,
                'quantity' => 2,
            ]);

        $response->assertStatus(201);

        $this->assertDatabaseHas('bookings', [
            'user_id' => $customer->id,
            'ticket_id' => $ticket->id,
            'quantity' => 2,
        ]);
    }

    public function test_prevents_double_booking(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $organizer = User::factory()->organizer()->create();
        $event = Event::factory()->create(['created_by' => $organizer->id]);
        $ticket = Ticket::factory()->create([
            'event_id' => $event->id,
            'quantity' => 100,
        ]);

        Booking::factory()->create([
            'user_id' => $customer->id,
            'ticket_id' => $ticket->id,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($customer, 'sanctum')
            ->postJson("/api/v1/booking", [
                'ticket_id' => $ticket->id,
                'quantity' => 2,
            ]);

        $response->assertStatus(400);
    }

    public function test_customer_can_cancel_own_booking(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $organizer = User::factory()->organizer()->create();
        $event = Event::factory()->create(['created_by' => $organizer->id]);
        $ticket = Ticket::factory()->create(['event_id' => $event->id]);

        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'ticket_id' => $ticket->id,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($customer, 'sanctum')
            ->patchJson("/api/v1/booking/{$booking->id}/cancel");

        $response->assertStatus(200);

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => 'cancelled',
        ]);
    }

    public function test_customer_can_view_own_bookings(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $organizer = User::factory()->organizer()->create();
        $event = Event::factory()->create(['created_by' => $organizer->id]);
        $ticket = Ticket::factory()->create(['event_id' => $event->id]);

        Booking::factory()->count(3)->create([
            'user_id' => $customer->id,
            'ticket_id' => $ticket->id,
        ]);

        $response = $this->actingAs($customer, 'sanctum')
            ->getJson('/api/v1/booking');

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data');
    }
}
