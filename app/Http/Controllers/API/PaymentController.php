<?php

namespace App\Http\Controllers\API;

use App\DTOs\Payment\CreatePaymentDto;
use App\DTOs\Payment\PaymentResponseDto;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use App\Services\PaymentService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    use ApiResponse;

    public function __construct(private PaymentService $paymentService)
    {
    }

    public function store(Request $request): JsonResponse
    {
        $validatedData = $this->validatePaymentData($request);
        $dto = CreatePaymentDto::fromRequest($validatedData);

        $booking = Booking::findOrFail($dto->bookingId);
        $this->authorizeBookingOwnership($booking, $request->user());
        $this->ensureBookingIsPending($booking);
        $this->ensurePaymentDoesNotExist($booking);

        $payment = $this->paymentService->processPayment($booking);
        $paymentDto = PaymentResponseDto::fromModel($payment);

        return $this->successResponse(
            $paymentDto->toArray(),
            'Payment processed successfully',
            201
        );
    }

    public function show(Payment $payment): JsonResponse
    {
        $payment->load('booking');
        $paymentDto = PaymentResponseDto::fromModel($payment);

        return $this->successResponse(
            $paymentDto->toArray(),
            'Payment retrieved successfully'
        );
    }

    private function validatePaymentData(Request $request): array
    {
        return $request->validate([
            'booking_id' => ['required', 'integer', 'exists:bookings,id'],
        ]);
    }

    private function authorizeBookingOwnership(Booking $booking, $user): void
    {
        if ($booking->user_id !== $user->id) {
            abort(403, 'You do not have permission to pay for this booking.');
        }
    }

    private function ensureBookingIsPending(Booking $booking): void
    {
        if ($booking->status !== 'pending') {
            abort(400, 'Only pending bookings can be paid.');
        }
    }

    private function ensurePaymentDoesNotExist(Booking $booking): void
    {
        if ($booking->payment()->exists()) {
            abort(400, 'Payment already exists for this booking.');
        }
    }
}
