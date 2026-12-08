<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\Registration;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Fictional demo data: 12 events in four states, plus registrations that
     * never exceed an event's capacity.
     */
    public function run(): void
    {
        // Same descriptions and venues as the Lab 2 / Lab 2b page.
        $classics = [
            ['Tech Hackathon 2026', 'A 24 hours programming competition for students.', 'Computer Centre Lab', 40, 'Coding'],
            ['Campus Music Festival', 'Live music performance held at university hall.', 'University Hall', 120, 'Music'],
            ['Sports Day', 'Inter-faculty sports competition.', 'Main Stadium', 200, 'Sports'],
        ];

        foreach ($classics as $i => [$title, $description, $venue, $capacity, $category]) {
            Event::factory()->withCapacity($capacity)->create([
                'title' => $title,
                'description' => $description,
                'venue' => $venue,
                'category' => $category,
                'starts_at' => now()->addWeeks($i + 2)->setTime(9 + $i * 3, 0),
            ]);
        }

        Event::factory()->count(3)->create();                                     // 3 more published
        Event::factory()->withCapacity(5)->create(['title' => 'Mini Coding Clinic', 'category' => 'Coding']); // will be full
        Event::factory()->count(2)->draft()->create();
        Event::factory()->count(2)->cancelled()->create();
        Event::factory()->completed()->create();                                   // total = 12

        // Registrations only for published events, always within capacity.
        foreach (Event::published()->get() as $event) {
            $count = $event->title === 'Mini Coding Clinic'
                ? $event->capacity
                : fake()->numberBetween(0, min(6, $event->capacity - 1));

            if ($count > 0) {
                Registration::factory()->count($count)->for($event)->create();
                $event->decrement('remaining_capacity', $count);
            }
        }
    }
}
