<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * The handbook says each lab must keep the working requirements of earlier labs.
 * These tests check that the home page still has the Lab 1 and Lab 2 content.
 */
class EarlierLabContentTest extends TestCase
{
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

    public function test_navbar_keeps_lab2_section_links(): void
    {
        $html = $this->homeHtml();

        foreach (['#about">About', '#featured">Featured Events', '#schedule">Schedule'] as $link) {
            $this->assertStringContainsString($link, $html);
        }
    }

    public function test_events_use_the_lab2_data_once_on_cards_and_schedule(): void
    {
        $html = $this->homeHtml();

        // Cards keep the Lab 2 descriptions and badges.
        $this->assertStringContainsString('A 24 hours programming competition for students.', $html);
        $this->assertStringContainsString('<span class="badge text-bg-danger">Hot</span>', $html);
        $this->assertStringContainsString('<span class="badge text-bg-warning">Music</span>', $html);

        // The schedule row matches the Lab 2 timetable.
        $this->assertMatchesRegularExpression(
            '#<td>2026-11-08</td>\\s*<td>09:00 - 17:00</td>\\s*<td>Tech Hackathon 2026</td>\\s*<td>Computer Centre Lab</td>#',
            $html
        );

        // Only one set of venues: the old Lab 3 venue must not appear anywhere.
        $this->assertStringNotContainsString('Engineering Block', $html);
        $this->assertSame(2, substr_count($html, 'Computer Centre Lab'));
    }
}
