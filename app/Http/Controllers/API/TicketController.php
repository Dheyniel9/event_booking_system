<?php

namespace App\Http\Controllers\API;

use App\DTOs\Ticket\CreateTicketDto;
use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TicketController extends Controller
{
    use ApiResponse;

    public function store(Request $request): JsonResponse
    {
        $validatedData = $this->validateTicketData($request);
        $dto = CreateTicketDto::fromRequest($validatedData);

        $this->authorizeEventOwnership($dto->eventId, $request->user());
        $ticket = $this->createTicket($dto);

        return $this->successResponse(
            $this->ticketToArray($ticket),
            'Ticket created successfully',
            201
        );
    }

    public function update(Request $request, Ticket $ticket): JsonResponse
    {
        $this->authorizeTicketOwnership($ticket, $request->user());
        $validatedData = $this->validateTicketUpdateData($request);
        $this->updateTicket($ticket, $validatedData);

        return $this->successResponse(
            $this->ticketToArray($ticket->fresh()),
            'Ticket updated successfully'
        );
    }

    public function destroy(Request $request, Ticket $ticket): JsonResponse
    {
        $this->authorizeTicketOwnership($ticket, $request->user());
        $ticket->delete();

        return $this->successResponse(
            null,
            'Ticket deleted successfully'
        );
    }

    private function validateTicketData(Request $request): array
    {
        return $request->validate([
            'type' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],
            'quantity' => ['required', 'integer', 'min:1'],
            'event_id' => ['required', 'integer', 'exists:events,id'],
        ]);
    }

    private function validateTicketUpdateData(Request $request): array
    {
        return $request->validate([
            'type' => ['sometimes', 'string', 'max:255'],
            'price' => ['sometimes', 'numeric', 'min:0'],
            'quantity' => ['sometimes', 'integer', 'min:1'],
        ]);
    }

    private function createTicket(CreateTicketDto $dto): Ticket
    {
        return Ticket::create($dto->toArray());
    }

    private function updateTicket(Ticket $ticket, array $data): void
    {
        $ticket->update($data);
    }

    private function authorizeEventOwnership(int $eventId, $user): void
    {
        $event = \App\Models\Event::findOrFail($eventId);
        if ($event->created_by !== $user->id && $user->role !== 'admin') {
            abort(403, 'You do not have permission to manage this event.');
        }
    }

    private function authorizeTicketOwnership(Ticket $ticket, $user): void
    {
        $ticket->load('event');
        if ($ticket->event->created_by !== $user->id && $user->role !== 'admin') {
            abort(403, 'You do not have permission to manage this ticket.');
        }
    }

    private function ticketToArray(Ticket $ticket): array
    {
        return [
            'id' => $ticket->id,
            'type' => $ticket->type,
            'price' => (float) $ticket->price,
            'quantity' => $ticket->quantity,
            'event_id' => $ticket->event_id,
            'created_at' => $ticket->created_at->toIso8601String(),
            'updated_at' => $ticket->updated_at->toIso8601String(),
        ];
    }
}
