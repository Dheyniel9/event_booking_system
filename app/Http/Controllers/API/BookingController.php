<?php

namespace App\Http\Controllers\API;

use App\DTOs\Booking\BookingResponseDto;
use App\DTOs\Booking\CreateBookingDto;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Ticket;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $bookings = $this->getUserBookings($request->user());

        $bookingsData = $bookings->map(
            fn($booking) => BookingResponseDto::fromModel($booking, true)->toArray()
        );

        return $this->successResponse(
            $bookingsData,
            'Bookings retrieved successfully'
        );
    }

    public function store(Request $request): JsonResponse
    {
        $validatedData = $this->validateBookingData($request);
        $dto = CreateBookingDto::fromRequest($validatedData);

        $ticket = Ticket::findOrFail($dto->ticketId);
        $this->checkTicketAvailability($ticket, $dto->quantity);

        $booking = $this->createBooking(
            $request->user(),
            $dto
        );

        $bookingDto = BookingResponseDto::fromModel($booking, true);

        return $this->successResponse(
            $bookingDto->toArray(),
            'Booking created successfully',
            201
        );
    }

    public function cancel(Request $request, Booking $booking): JsonResponse
    {
        $this->authorizeBookingOwnership($booking, $request->user());
        $this->cancelBooking($booking);

        $bookingDto = BookingResponseDto::fromModel($booking->fresh(), true);

        return $this->successResponse(
            $bookingDto->toArray(),
            'Booking cancelled successfully'
        );
    }

    private function validateBookingData(Request $request): array
    {
        return $request->validate([
            'ticket_id' => ['required', 'integer', 'exists:tickets,id'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);
    }

    private function getUserBookings($user)
    {
        return Booking::with(['ticket.event', 'payment'])
            ->where('user_id', $user->id)
            ->latest()
            ->get();
    }

    private function createBooking($user, CreateBookingDto $dto): Booking
    {
        return Booking::create([
            'user_id' => $user->id,
            'ticket_id' => $dto->ticketId,
            'quantity' => $dto->quantity,
            'status' => 'pending',
        ]);
    }

    private function cancelBooking(Booking $booking): void
    {
        if ($booking->status === 'cancelled') {
            abort(400, 'Booking is already cancelled.');
        }

        $booking->update(['status' => 'cancelled']);
    }

    private function authorizeBookingOwnership(Booking $booking, $user): void
    {
        if ($booking->user_id !== $user->id) {
            abort(403, 'You do not have permission to cancel this booking.');
        }
    }

    private function checkTicketAvailability(Ticket $ticket, int $quantity): void
    {
        if ($ticket->quantity < $quantity) {
            abort(400, 'Not enough tickets available.');
        }
    }
}
