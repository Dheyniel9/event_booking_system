<?php

namespace App\DTOs\Payment;

use App\Models\Payment;

class PaymentResponseDto
{
    public function __construct(
        public readonly int $id,
        public readonly int $bookingId,
        public readonly float $amount,
        public readonly string $status,
        public readonly string $createdAt,
    ) {
    }

    public static function fromModel(Payment $payment): self
    {
        return new self(
            id: $payment->id,
            bookingId: $payment->booking_id,
            amount: (float) $payment->amount,
            status: $payment->status,
            createdAt: $payment->created_at->toIso8601String(),
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'booking_id' => $this->bookingId,
            'amount' => $this->amount,
            'status' => $this->status,
            'created_at' => $this->createdAt,
        ];
    }
}
