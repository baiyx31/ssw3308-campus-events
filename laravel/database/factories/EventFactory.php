<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $capacity = fake()->numberBetween(10, 80);

        return [
            'organizer_id' => User::factory()->organizer(),
            'title' => fake()->unique()->randomElement(['Robotics', 'Poetry', 'Startup', 'Chess', 'Film', 'Photography', 'Cloud', 'Debate', 'Volunteer', 'Career', 'Esports', 'Art', 'Drone', 'Language', 'Gardening', 'Cooking', 'Astronomy', 'Theatre', 'Data', 'Design', 'Wellness', 'Coding', 'History', 'Dance'])
                .' '.fake()->randomElement(['Workshop', 'Night', 'Meetup', 'Showcase', 'Clinic', 'Fair']),
            'description' => fake()->sentence(14),
            'starts_at' => fake()->dateTimeBetween('+1 week', '+4 months')->format('Y-m-d H:i:00'),
            'venue' => fake()->randomElement(['Main University Hall', 'Library Seminar Room', 'Engineering Block, Lab 3', 'Student Centre', 'Main Sports Field']),
            'category' => fake()->randomElement(Event::CATEGORIES),
            'capacity' => $capacity,
            'remaining_capacity' => $capacity,
            'status' => 'published',
        ];
    }

    public function draft(): static
    {
        return $this->state(['status' => 'draft']);
    }

    public function cancelled(): static
    {
        return $this->state(['status' => 'cancelled']);
    }

    public function completed(): static
    {
        return $this->state(fn () => [
            'status' => 'completed',
            'starts_at' => fake()->dateTimeBetween('-3 months', '-1 day')->format('Y-m-d H:i:00'),
        ]);
    }

    public function withCapacity(int $capacity): static
    {
        return $this->state(['capacity' => $capacity, 'remaining_capacity' => $capacity]);
    }
}
