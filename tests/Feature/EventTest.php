<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventTest extends TestCase
{
    use RefreshDatabase;

    public function test_organizer_can_create_event(): void
    {
        $organizer = User::factory()->organizer()->create();

        $response = $this->actingAs($organizer, 'sanctum')
            ->postJson('/api/v1/event', [
                'title' => 'Tech Conference',
                'description' => 'A conference about technology',
                'date' => now()->addDays(30)->format('Y-m-d'),
                'location' => 'New York',
            ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => ['id', 'title', 'description'],
            ]);

        $this->assertDatabaseHas('events', [
            'title' => 'Tech Conference',
        ]);
    }

    public function test_customer_cannot_create_event(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $response = $this->actingAs($customer, 'sanctum')
            ->postJson('/api/v1/event', [
                'title' => 'Tech Conference',
                'description' => 'A conference about technology',
                'date' => now()->addDays(30)->format('Y-m-d'),
                'location' => 'New York',
            ]);

        $response->assertStatus(403);
    }

    public function test_can_list_events_with_filters(): void
    {
        $organizer = User::factory()->organizer()->create();

        Event::factory()->create([
            'title' => 'Event One',
            'created_by' => $organizer->id,
            'date' => now()->addDays(10),
        ]);

        Event::factory()->create([
            'title' => 'Event Two',
            'created_by' => $organizer->id,
            'date' => now()->addDays(20),
        ]);

        $response = $this->getJson('/api/v1/event?search=One');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => ['data'],
            ]);
    }

    public function test_organizer_can_update_own_event(): void
    {
        $organizer = User::factory()->organizer()->create();
        $event = Event::factory()->create(['created_by' => $organizer->id]);

        $response = $this->actingAs($organizer, 'sanctum')
            ->patchJson("/api/v1/event/{$event->id}", [
                'title' => 'Updated Event',
                'description' => 'Updated description',
                'date' => now()->addDays(30)->format('Y-m-d'),
                'location' => 'Boston',
            ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'title' => 'Updated Event',
        ]);
    }

    public function test_organizer_cannot_update_other_organizers_event(): void
    {
        $organizer1 = User::factory()->organizer()->create();
        $organizer2 = User::factory()->organizer()->create();
        $event = Event::factory()->create(['created_by' => $organizer1->id]);

        $response = $this->actingAs($organizer2, 'sanctum')
            ->patchJson("/api/v1/event/{$event->id}", [
                'title' => 'Hacked Event',
                'description' => 'Hacked description',
                'date' => now()->addDays(30)->format('Y-m-d'),
                'location' => 'Nowhere',
            ]);

        $response->assertStatus(403);
    }
}
