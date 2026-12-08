<?php

namespace Tests\Feature\Api;

use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Lab 7 Task 2: /api/v1/events with API Resources, pagination meta,
 * ISO 8601 dates and allowlisted filter / sort / page parameters.
 */
class EventApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_list_uses_the_resource_shape_with_pagination_meta_and_iso_dates(): void
    {
        Event::factory()->count(8)->create();
        Event::factory()->draft()->create(['title' => 'Secret Draft']);

        $response = $this->getJson('/api/v1/events')->assertOk()
            ->assertJsonStructure([
                'data' => [['id', 'title', 'description', 'venue', 'category', 'status', 'starts_at', 'capacity', 'remaining', 'is_full', 'created_at', 'updated_at']],
                'links' => ['first', 'last', 'prev', 'next'],
                'meta' => ['current_page', 'last_page', 'per_page', 'total', 'from', 'to'],
            ])
            ->assertJsonPath('meta.total', 8)
            ->assertJsonPath('meta.per_page', 6)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonCount(6, 'data');

        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}[+-]\d{2}:\d{2}$/', $response->json('data.0.starts_at'));
        $this->assertStringNotContainsString('Secret Draft', $response->getContent());
        $this->assertArrayNotHasKey('organizer_id', $response->json('data.0'));
        $this->getJson('/api/v1/events?page=2')->assertJsonCount(2, 'data');
    }

    public function test_filters_by_search_category_and_availability(): void
    {
        $text = ['description' => 'A fictional campus activity.'];
        Event::factory()->create(['title' => 'Jazz Night', 'category' => 'Music', 'venue' => 'Student Centre'] + $text);
        Event::factory()->create(['title' => 'Robot Build', 'category' => 'Coding', 'venue' => 'Main University Hall'] + $text);
        $full = Event::factory()->withCapacity(3)->create(['title' => 'Packed Clinic', 'category' => 'Coding', 'venue' => 'Library Seminar Room'] + $text);
        $full->forceFill(['remaining_capacity' => 0])->save();

        $this->getJson('/api/v1/events?filter[q]=hall')->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.title', 'Robot Build');
        $this->getJson('/api/v1/events?filter[category]=Coding')->assertJsonPath('meta.total', 2);
        $this->getJson('/api/v1/events?filter[category]=Coding&filter[availability]=full')
            ->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.is_full', true);
        $this->getJson('/api/v1/events?filter[availability]=open')->assertJsonPath('meta.total', 2);
    }

    public function test_sort_allowlist_works_and_page_links_keep_the_query(): void
    {
        foreach (['Bravo Meetup', 'Alpha Meetup', 'Charlie Meetup'] as $title) {
            Event::factory()->create(['title' => $title]);
        }

        $this->getJson('/api/v1/events?sort=title')->assertJsonPath('data.0.title', 'Alpha Meetup');
        $this->getJson('/api/v1/events?sort=-title')->assertJsonPath('data.0.title', 'Charlie Meetup');
        $next = $this->getJson('/api/v1/events?sort=title&per_page=1')->json('links.next');
        $this->assertStringContainsString('sort=title', $next);
        $this->assertStringContainsString('per_page=1', $next);
    }

    public function test_unsupported_sort_filter_and_parameters_are_rejected_with_422(): void
    {
        $this->getJson('/api/v1/events?sort=password')
            ->assertStatus(422)
            ->assertJsonPath('code', 'validation_failed')
            ->assertJsonPath('errors.sort.0', 'Unsupported sort field. Allowed: starts_at, -starts_at, title, -title, remaining, -remaining.');

        $this->getJson('/api/v1/events?filter[organizer_id]=1')->assertStatus(422)->assertJsonValidationErrors(['filter']);
        $this->getJson('/api/v1/events?filter[category]=Hacking&page=0&per_page=500')
            ->assertStatus(422)->assertJsonValidationErrors(['filter.category', 'page', 'per_page']);
        $this->getJson('/api/v1/events?debug=1')->assertStatus(422)->assertJsonValidationErrors(['debug']);
    }

    public function test_detail_returns_published_event_and_404_for_draft_unknown_or_non_numeric(): void
    {
        $event = Event::factory()->create(['title' => 'Robot Build']);
        $draft = Event::factory()->draft()->create();

        $this->getJson("/api/v1/events/{$event->id}")->assertOk()
            ->assertJsonPath('data.title', 'Robot Build')
            ->assertJsonPath('data.organizer.name', $event->organizer->name)
            ->assertJsonMissingPath('data.organizer.email');

        $this->getJson("/api/v1/events/{$draft->id}")->assertNotFound()->assertJsonPath('code', 'not_found');
        $this->getJson('/api/v1/events/999999')->assertNotFound()->assertJsonPath('code', 'not_found');
        $this->getJson('/api/v1/events/abc')->assertNotFound();
    }
}
