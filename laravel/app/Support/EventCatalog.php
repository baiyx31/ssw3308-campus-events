<?php

namespace App\Support;

/**
 * Lab 3 only: a fixed, fictional list of events kept in PHP memory.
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
                'description' => 'A 24-hour programming competition for students.',
                'starts_at' => '2026-12-12 09:00',
                'venue' => 'Engineering Block, Lab 3',
                'category' => 'Coding',
            ],
            2 => [
                'id' => 2,
                'title' => 'Campus Music Festival',
                'description' => 'Live music performances held at the university hall.',
                'starts_at' => '2026-12-18 19:30',
                'venue' => 'Main University Hall',
                'category' => 'Music',
            ],
            3 => [
                'id' => 3,
                'title' => 'Sports Day',
                'description' => 'Inter-faculty sports competition on the main field.',
                'starts_at' => '2027-01-09 08:00',
                'venue' => 'Main Sports Field',
                'category' => 'Sports',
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
