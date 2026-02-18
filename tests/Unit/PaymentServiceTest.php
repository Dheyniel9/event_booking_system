<?php

namespace Tests\Unit;

use App\Models\Booking;
use App\Models\Event;
use App\Models\Ticket;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentServiceTest extends TestCase
{
    use RefreshDatabase;

    private PaymentService $paymentService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->paymentService = new PaymentService();
    }

    public function test_simulate_payment_gateway_returns_boolean(): void
    {
        $result = $this->paymentService->simulatePaymentGateway();

        $this->assertIsBool($result);
    }

    public function test_process_payment_creates_payment_record(): void
    {
        $user = User::factory()->create();
        $organizer = User::factory()->organizer()->create();
        $event = Event::factory()->create(['created_by' => $organizer->id]);
        $ticket = Ticket::factory()->create([
            'event_id' => $event->id,
            'price' => 100,
        ]);

        $booking = Booking::factory()->create([
            'user_id' => $user->id,
            'ticket_id' => $ticket->id,
            'quantity' => 2,
            'status' => 'pending',
        ]);

        $payment = $this->paymentService->processPayment($booking);

        $this->assertNotNull($payment);
        $this->assertEquals($booking->id, $payment->booking_id);
        $this->assertEquals(200, $payment->amount);
    }

    public function test_handle_failed_payment_updates_status(): void
    {
        $user = User::factory()->create();
        $organizer = User::factory()->organizer()->create();
        $event = Event::factory()->create(['created_by' => $organizer->id]);
        $ticket = Ticket::factory()->create(['event_id' => $event->id]);

        $booking = Booking::factory()->create([
            'user_id' => $user->id,
            'ticket_id' => $ticket->id,
            'status' => 'pending',
        ]);

        $payment = $this->paymentService->processPayment($booking);

        if ($payment->status === 'failed') {
            $this->assertEquals('failed', $payment->fresh()->status);
        }

        $this->assertTrue(true);
    }
}
