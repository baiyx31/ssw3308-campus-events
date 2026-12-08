<?php

namespace App\Support;

/**
 * Lab 3 only: a fixed, fictional list of events kept in PHP memory.
 * The events, dates, times, venues and badges are the same ones used in Lab 2 / Lab 2b.
 * Lab 4 replaces this with the events table in MySQL.
 */
class EventCatalog
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public static function all(): array
    {
        return [
            1 => [
                'id' => 1,
                'title' => 'Tech Hackathon 2026',
                'description' => 'A 24 hours programming competition for students.',
                'starts_at' => '2026-11-08 09:00',
                'date' => '2026-11-08',
                'time' => '09:00 - 17:00',
                'venue' => 'Computer Centre Lab',
                'category' => 'Coding',
                'category_class' => 'text-bg-primary',
                'badge' => 'Hot',
                'badge_class' => 'text-bg-danger',
            ],
            2 => [
                'id' => 2,
                'title' => 'Campus Music Festival',
                'description' => 'Live music performance held at university hall.',
                'starts_at' => '2026-11-15 19:00',
                'date' => '2026-11-15',
                'time' => '19:00 - 22:00',
                'venue' => 'University Hall',
                'category' => 'Music',
                'category_class' => 'text-bg-warning',
                'badge' => 'New',
                'badge_class' => 'text-bg-success',
            ],
            3 => [
                'id' => 3,
                'title' => 'Sports Day',
                'description' => 'Inter-faculty sports competition.',
                'starts_at' => '2026-11-22 08:00',
                'date' => '2026-11-22',
                'time' => '08:00 - 18:00',
                'venue' => 'Main Stadium',
                'category' => 'Sports',
                'category_class' => 'text-bg-secondary',
                'badge' => 'Annual',
                'badge_class' => 'text-bg-info',
            ],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(int $id): ?array
    {
        return self::all()[$id] ?? null;
    }

    /**
     * @return array<int, int>
     */
    public static function ids(): array
    {
        return array_keys(self::all());
    }
}
