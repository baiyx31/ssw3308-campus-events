<?php

namespace Tests\Feature;

use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The handbook says each lab must keep the working requirements of earlier labs.
 * These tests check that the home page still has the Lab 1 and Lab 2 content.
 */
class EarlierLabContentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Event::factory()->withCapacity(10)->create([
            'title' => 'Campus Music Festival',
            'venue' => 'University Hall',
            'starts_at' => '2027-01-15 19:00:00',
        ]);
    }

    private function homeHtml(): string
    {
        $response = $this->get(route('home'));
        $response->assertOk();

        return $response->getContent();
    }

    public function test_home_keeps_lab1_about_section_and_links(): void
    {
        $html = $this->homeHtml();

        $this->assertMatchesRegularExpression('#<section id="about"[^>]*>.*?<h2[^>]*>About</h2>#s', $html);
        $this->assertStringContainsString('<a href="https://www.upm.edu.my">UPM</a>', $html);
        $this->assertStringContainsString('<a href="#featured">Jump to Featured Events</a>', $html);
        $this->assertMatchesRegularExpression('#<section id="featured"[^>]*>\s*<h2[^>]*>Featured Events</h2>#s', $html);
    }

    public function test_home_keeps_lab1_emblem_image_with_alt_text(): void
    {
        $html = $this->homeHtml();

        $this->assertMatchesRegularExpression(
            '#<img src="[^"]*/images/upm\.png" alt="This is the UPM school emblem\."#',
            $html
        );
        $this->assertFileExists(public_path('images/upm.png'));
    }

    public function test_home_keeps_lab2_responsive_schedule_table(): void
    {
        $html = $this->homeHtml();

        $this->assertMatchesRegularExpression('#<section id="schedule"[^>]*>\s*<h2[^>]*>Event Schedule</h2>#s', $html);
        $this->assertMatchesRegularExpression('#<div class="table-responsive">\s*<table class="table[^"]*">#', $html);
        $this->assertMatchesRegularExpression(
            '#<th scope="col">Date</th>\s*<th scope="col">Time</th>\s*<th scope="col">Event</th>\s*<th scope="col">Venue</th>#',
            $html
        );
        $this->assertStringContainsString('<caption>Upcoming campus events timetable</caption>', $html);
    }

    public function test_schedule_lists_the_same_published_events_as_the_cards(): void
    {
        Event::factory()->draft()->create(['title' => 'Secret Draft Event']);

        $html = $this->homeHtml();
        $schedule = substr($html, strpos($html, 'id="schedule"'));

        $this->assertMatchesRegularExpression(
            '#<td>2027-01-15</td>\s*<td>19:00</td>\s*<td>Campus Music Festival</td>\s*<td>University Hall</td>#',
            $schedule
        );
        $this->assertStringNotContainsString('Secret Draft Event', $html);
    }

    public function test_navbar_keeps_lab2_section_links(): void
    {
        $html = $this->homeHtml();

        foreach (['#about">About', '#featured">Featured Events', '#schedule">Schedule'] as $link) {
            $this->assertStringContainsString($link, $html);
        }
    }

    public function test_seeded_classic_events_keep_the_lab2_descriptions_and_venues(): void
    {
        $this->seed();

        $expected = [
            'Tech Hackathon 2026' => ['A 24 hours programming competition for students.', 'Computer Centre Lab'],
            'Campus Music Festival' => ['Live music performance held at university hall.', 'University Hall'],
            'Sports Day' => ['Inter-faculty sports competition.', 'Main Stadium'],
        ];

        foreach ($expected as $title => [$description, $venue]) {
            $event = Event::where('title', $title)->where('description', $description)->first();
            $this->assertNotNull($event, "Seeded event missing: {$title}");
            $this->assertSame($venue, $event->venue);
        }
    }
}
