<?php

namespace App\Http\Controllers\API;

use App\DTOs\Event\CreateEventDto;
use App\DTOs\Event\EventResponseDto;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class EventController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $cacheKey = $this->generateCacheKey($request);

        $events = Cache::tags(['events'])
            ->remember($cacheKey, 600, function () use ($request) {
                $query = Event::with('tickets');

                $this->applyFilters($query, $request);
                $this->applySearch($query, $request);

                return $query->paginate(15);
            });

        // Convert to DTOs
        $eventsData = $events->through(
            fn($event) => EventResponseDto::fromModel($event, true)->toArray()
        );

        return $this->successResponse(
            $eventsData,
            'Events retrieved successfully'
        );
    }

    public function show(Event $event): JsonResponse
    {
        $event->load('tickets');
        $eventDto = EventResponseDto::fromModel($event, true);

        return $this->successResponse(
            $eventDto->toArray(),
            'Event retrieved successfully'
        );
    }

    public function store(Request $request): JsonResponse
    {
        $validatedData = $this->validateEventData($request);
        $dto = CreateEventDto::fromRequest($validatedData);

        $event = $this->createEvent($dto, $request->user());
        $eventDto = EventResponseDto::fromModel($event);

        return $this->successResponse(
            $eventDto->toArray(),
            'Event created successfully',
            201
        );
    }

    public function update(Request $request, Event $event): JsonResponse
    {
        $this->authorizeEventOwnership($event, $request->user());
        $validatedData = $this->validateEventData($request);
        $dto = CreateEventDto::fromRequest($validatedData);

        $this->updateEvent($event, $dto);
        $eventDto = EventResponseDto::fromModel($event->fresh());

        return $this->successResponse(
            $eventDto->toArray(),
            'Event updated successfully'
        );
    }

    public function destroy(Request $request, Event $event): JsonResponse
    {
        $this->authorizeEventOwnership($event, $request->user());
        $event->delete();

        return $this->successResponse(
            null,
            'Event deleted successfully'
        );
    }

    private function applyFilters($query, Request $request): void
    {
        if ($request->has('date')) {
            $query->filterByDate($request->input('date'));
        }

        if ($request->has('location')) {
            $query->where('location', 'like', '%' . $request->input('location') . '%');
        }
    }

    private function applySearch($query, Request $request): void
    {
        if ($request->has('search')) {
            $query->searchByTitle($request->input('search'));
        }
    }

    private function validateEventData(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'date' => ['required', 'date', 'after:today'],
            'location' => ['required', 'string', 'max:255'],
        ]);
    }

    private function createEvent(CreateEventDto $dto, $user): Event
    {
        return Event::create([
            ...$dto->toArray(),
            'created_by' => $user->id,
        ]);
    }

    private function updateEvent(Event $event, CreateEventDto $dto): void
    {
        $event->update($dto->toArray());
    }

    private function authorizeEventOwnership(Event $event, $user): void
    {
        if ($event->created_by !== $user->id && $user->role !== 'admin') {
            abort(403, 'You do not have permission to modify this event.');
        }
    }

    private function generateCacheKey(Request $request): string
    {
        $filters = [
            'page' => $request->input('page', 1),
            'date' => $request->input('date'),
            'location' => $request->input('location'),
            'search' => $request->input('search'),
        ];

        $filtersHash = md5(json_encode($filters));

        return "events_list_{$filters['page']}_{$filtersHash}";
    }
}
