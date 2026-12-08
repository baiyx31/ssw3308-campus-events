<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Registration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Lab 6: the Blade host page and the JSON contract used by the Vue explorer.
 */
class ExplorerTest extends TestCase
{
    use RefreshDatabase;

    public function test_explorer_page_has_one_mount_element_with_configuration_only(): void
    {
        $html = $this->get('/explorer')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'id="event-explorer"'));
        $this->assertStringContainsString('data-api-base="'.url('/explorer/api').'"', $html);
        $this->assertStringContainsString('data-csrf-token="', $html);
        $this->assertStringContainsString('Use the standard event list', $html); // fallback with JS off
    }

    public function test_events_json_is_paginated_and_only_lists_published_events(): void
    {
        Event::factory()->count(8)->create();
        Event::factory()->draft()->create(['title' => 'Secret Draft']);

        $response = $this->getJson('/explorer/api/events')->assertOk()
            ->assertJsonStructure([
                'data' => [['id', 'title', 'description', 'venue', 'category', 'starts_at', 'capacity', 'remaining', 'is_full']],
                'meta' => ['current_page', 'last_page', 'per_page', 'total'],
            ])
            ->assertJsonPath('meta.total', 8)
            ->assertJsonPath('meta.per_page', 6)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonCount(6, 'data');

        $this->assertStringNotContainsString('Secret Draft', $response->getContent());
        $this->getJson('/explorer/api/events?page=2')->assertJsonCount(2, 'data');
    }

    public function test_events_json_filters_by_search_category_and_availability(): void
    {
        // Fixed text so the random factory values can never match "hall" by accident.
        $text = ['description' => 'A fictional campus activity.'];
        Event::factory()->create(['title' => 'Jazz Night', 'category' => 'Music', 'venue' => 'Student Centre'] + $text);
        Event::factory()->create(['title' => 'Robot Build', 'category' => 'Coding', 'venue' => 'Main University Hall'] + $text);
        $full = Event::factory()->withCapacity(3)->create(['title' => 'Packed Clinic', 'category' => 'Coding', 'venue' => 'Library Seminar Room'] + $text);
        $full->forceFill(['remaining_capacity' => 0])->save();

        $this->getJson('/explorer/api/events?q=hall')->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.title', 'Robot Build');
        $this->getJson('/explorer/api/events?category=Coding')->assertJsonPath('meta.total', 2);
        $this->getJson('/explorer/api/events?category=Coding&availability=full')
            ->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.is_full', true);
    }

    public function test_invalid_filter_values_are_rejected_with_422(): void
    {
        $this->getJson('/explorer/api/events?category=Hacking&page=0')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['category', 'page']);
    }

    public function test_registration_json_success_returns_201_and_new_capacity(): void
    {
        $event = Event::factory()->withCapacity(5)->create(['title' => 'Robot Build']);

        $this->postJson('/explorer/api/registrations', [
            'event_id' => $event->id,
            'name' => 'Test Student',
            'email' => 'test.student@example.com',
            'attendance_mode' => 'online',
            'terms' => true,
        ])->assertCreated()
            ->assertJsonPath('message', 'Registration confirmed for Robot Build.')
            ->assertJsonPath('data.event.id', $event->id)
            ->assertJsonPath('data.event.remaining', 4);

        $this->assertSame(4, $event->fresh()->remaining_capacity);
        $this->assertDatabaseHas('registrations', ['email' => 'test.student@example.com', 'event_id' => $event->id]);
    }

    public function test_registration_json_validation_errors_use_field_keys(): void
    {
        $event = Event::factory()->create();

        $this->postJson('/explorer/api/registrations', ['event_id' => $event->id, 'email' => 'abc'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'attendance_mode', 'terms']);

        $this->assertSame(0, Registration::count());
    }

    public function test_full_event_is_rejected_by_the_server_even_if_the_client_sends_it(): void
    {
        $event = Event::factory()->withCapacity(1)->create();
        $event->forceFill(['remaining_capacity' => 0])->save();

        $this->postJson('/explorer/api/registrations', [
            'event_id' => $event->id, 'name' => 'Test Student', 'email' => 'late@example.com',
            'attendance_mode' => 'online', 'terms' => true,
        ])->assertStatus(422)->assertJsonPath('errors.event_id.0', 'Sorry, this event is full.');
    }
}
