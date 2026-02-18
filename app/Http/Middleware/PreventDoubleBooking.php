<?php

namespace App\Http\Middleware;

use App\Models\Booking;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PreventDoubleBooking
{
    public function handle(Request $request, Closure $next): Response
    {
        $ticketId = $this->getTicketIdFromRequest($request);

        if ($this->userHasActiveBooking($request->user(), $ticketId)) {
            return $this->doubleBookingResponse();
        }

        return $next($request);
    }

    private function getTicketIdFromRequest(Request $request): ?int
    {
        // Get ticket_id from request body
        return $request->input('ticket_id');
    }

    private function userHasActiveBooking($user, ?int $ticketId): bool
    {
        if (!$user || !$ticketId) {
            return false;
        }

        return Booking::where('user_id', $user->id)
            ->where('ticket_id', $ticketId)
            ->whereIn('status', ['pending', 'confirmed'])
            ->exists();
    }

    private function doubleBookingResponse(): Response
    {
        return response()->json([
            'success' => false,
            'message' => 'You already have an active booking for this ticket.',
            'data' => null,
            'errors' => null,
        ], 400);
    }
}
