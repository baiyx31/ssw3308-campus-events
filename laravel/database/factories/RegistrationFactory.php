<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Use through RegistrationService or the seeder so free seats stay correct.
 *
 * @extends Factory<Registration>
 */
class RegistrationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'user_id' => User::factory()->student(),
            // Name and email are copied from the student account, like the real flow.
            'name' => fn (array $attributes) => User::find($attributes['user_id'])?->name ?? fake()->name(),
            'email' => fn (array $attributes) => User::find($attributes['user_id'])?->email ?? fake()->unique()->safeEmail(),
            'attendance_mode' => fake()->randomElement(Registration::ATTENDANCE_MODES),
        ];
    }
}
