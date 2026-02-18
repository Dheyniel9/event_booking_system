<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Event;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create 2 admins
        $admins = User::factory()->count(2)->admin()->create();

        // Create 3 organizers
        $organizers = User::factory()->count(3)->organizer()->create();

        // Create 10 customers
        $customers = User::factory()->count(10)->create();

        // Create 5 events by organizers
        $events = collect();
        foreach ($organizers as $organizer) {
            $event = Event::factory()->create([
                'created_by' => $organizer->id,
            ]);
            $events->push($event);
        }

        // Create additional events to reach 5 total
        if ($events->count() < 5) {
            Event::factory()
                ->count(5 - $events->count())
                ->create([
                    'created_by' => $organizers->random()->id,
                ]);
        }

        // Create 15 tickets across events (3 per event)
        Event::all()->each(function ($event) {
            Ticket::factory()->count(3)->create([
                'event_id' => $event->id,
            ]);
        });

        // Create 20 bookings by customers
        $allTickets = Ticket::all();
        foreach (range(1, 20) as $index) {
            Booking::factory()->create([
                'user_id' => $customers->random()->id,
                'ticket_id' => $allTickets->random()->id,
            ]);
        }
    }
}
