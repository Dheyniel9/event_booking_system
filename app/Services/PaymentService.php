<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Payment;

class PaymentService
{
    public function processPayment(Booking $booking): Payment
    {
        $amount = $this->calculatePaymentAmount($booking);
        $isSuccessful = $this->simulatePaymentGateway();

        $payment = $this->createPayment($booking, $amount, $isSuccessful);

        if (!$isSuccessful) {
            $this->handleFailedPayment($payment);
        } else {
            $this->confirmBooking($booking);
        }

        return $payment;
    }

    public function simulatePaymentGateway(): bool
    {
        return rand(0, 100) > 20;
    }

    public function handleFailedPayment(Payment $payment): void
    {
        $payment->update(['status' => 'failed']);
    }

    private function calculatePaymentAmount(Booking $booking): float
    {
        $booking->load('ticket');
        return $booking->ticket->price * $booking->quantity;
    }

    private function createPayment(
        Booking $booking,
        float $amount,
        bool $isSuccessful
    ): Payment {
        return Payment::create([
            'booking_id' => $booking->id,
            'amount' => $amount,
            'status' => $isSuccessful ? 'success' : 'failed',
        ]);
    }

    private function confirmBooking(Booking $booking): void
    {
        $booking->update(['status' => 'confirmed']);
    }
}
