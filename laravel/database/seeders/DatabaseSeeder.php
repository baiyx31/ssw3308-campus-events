<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Shared password of the fictional demo accounts (local coursework only). */
    public const DEMO_PASSWORD = 'Demo-Pass-2026';

    /**
     * Fictional demo data: 4 demo accounts, 12 events in four states owned by
     * the two organizers, plus registrations that never exceed capacity.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            // Demo accounts with a published password must never reach a real server.
            $this->command?->error('DatabaseSeeder only creates demo data. It refuses to run in production.');

            return;
        }

        $olivia = $this->account('Olivia Organizer', 'olivia.organizer@example.test', 'organizer');
        $omar = $this->account('Omar Organizer', 'omar.organizer@example.test', 'organizer');
        $this->account('Sara Student', 'sara.student@example.test', 'student');
        $this->account('Sam Student', 'sam.student@example.test', 'student');

        // Same descriptions and venues as the Lab 2 / Lab 2b page.
        $classics = [
            ['Tech Hackathon 2026', 'A 24 hours programming competition for students.', 'Computer Centre Lab', 40, 'Coding'],
            ['Campus Music Festival', 'Live music performance held at university hall.', 'University Hall', 120, 'Music'],
            ['Sports Day', 'Inter-faculty sports competition.', 'Main Stadium', 200, 'Sports'],
        ];

        foreach ($classics as $i => [$title, $description, $venue, $capacity, $category]) {
            Event::factory()->withCapacity($capacity)->for($olivia, 'organizer')->create([
                'title' => $title,
                'description' => $description,
                'venue' => $venue,
                'category' => $category,
                'starts_at' => now()->addWeeks($i + 2)->setTime(9 + $i * 3, 0),
            ]);
        }

        Event::factory()->count(3)->for($omar, 'organizer')->create();             // 3 more published
        Event::factory()->withCapacity(5)->for($omar, 'organizer')->create(['title' => 'Mini Coding Clinic', 'category' => 'Coding']); // will be full
        Event::factory()->count(2)->draft()->for($olivia, 'organizer')->create();
        Event::factory()->count(2)->cancelled()->for($omar, 'organizer')->create();
        Event::factory()->completed()->for($olivia, 'organizer')->create();       // total = 12

        // Registrations only for published events, always within capacity.
        // Each one belongs to its own fictional student account (factory data).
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

    private function account(string $name, string $email, string $role): User
    {
        $user = User::factory()->create(['name' => $name, 'email' => $email, 'password' => self::DEMO_PASSWORD]);
        $user->forceFill(['role' => $role])->save(); // role is not mass assignable

        return $user;
    }
}
