<?php

namespace Tests\Feature;

use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientScriptingTest extends TestCase
{
    use RefreshDatabase;

    public function test_availability_endpoint_returns_remaining_seats_as_json(): void
    {
        $event = Event::factory()->withCapacity(30)->create(['title' => 'Robotics Taster']);

        $this->getJson("/events/{$event->id}/availability")
            ->assertOk()
            ->assertExactJson([
                'id' => $event->id,
                'title' => 'Robotics Taster',
                'capacity' => 30,
                'remaining' => 30,
                'is_full' => false,
            ]);
    }

    public function test_full_event_reports_zero_remaining(): void
    {
        $event = Event::factory()->withCapacity(4)->create();
        $event->forceFill(['remaining_capacity' => 0])->save();

        $this->getJson("/events/{$event->id}/availability")
            ->assertOk()
            ->assertJson(['remaining' => 0, 'is_full' => true]);
    }

    public function test_unknown_event_returns_404_json(): void
    {
        $this->getJson('/events/999999/availability')->assertNotFound();
        $this->getJson('/events/abc/availability')->assertNotFound();
    }

    public function test_closed_event_returns_422_with_message(): void
    {
        $event = Event::factory()->cancelled()->create();

        $this->getJson("/events/{$event->id}/availability")
            ->assertStatus(422)
            ->assertJson(['message' => 'Registration is closed for this event.']);
    }

    public function test_failure_simulation_is_disabled_outside_local(): void
    {
        $event = Event::factory()->create();

        $this->getJson("/events/{$event->id}/availability?simulate=500")
            ->assertOk()
            ->assertJsonStructure(['id', 'remaining']);
    }

    public function test_failure_simulation_works_in_local_for_manual_tests(): void
    {
        $this->app['env'] = 'local';
        $event = Event::factory()->create();

        $this->getJson("/events/{$event->id}/availability?simulate=500")->assertStatus(500);
        $this->getJson("/events/{$event->id}/availability?simulate=404")->assertNotFound();
        $this->getJson("/events/{$event->id}/availability?simulate=422")->assertStatus(422);
        $this->get("/events/{$event->id}/availability?simulate=badjson")
            ->assertOk()
            ->assertSee('{"remaining": 5,', false);
    }

    public function test_server_side_filter_works_without_javascript(): void
    {
        Event::factory()->create(['title' => 'Jazz Evening', 'category' => 'Music']);
        Event::factory()->create(['title' => 'Python Basics', 'category' => 'Coding']);
        $full = Event::factory()->withCapacity(3)->create(['title' => 'Tiny Yoga', 'category' => 'Wellness']);
        $full->forceFill(['remaining_capacity' => 0])->save();

        $response = $this->get('/?category=Music');
        $response->assertOk()
            ->assertSee('Showing 1 of 3 events')
            ->assertSee('Jazz Evening');

        // All cards are still in the page; non-matching ones carry the hidden attribute.
        $html = $response->getContent();
        $this->assertMatchesRegularExpression('/data-title="Python Basics"[^>]*hidden/s', $html);
        $this->assertDoesNotMatchRegularExpression('/data-title="Jazz Evening"[^>]*hidden/s', $html);

        $this->get('/?availability=full')->assertSee('Showing 1 of 3 events');
        $this->get('/?q=python')->assertSee('Showing 1 of 3 events');
        $this->get('/?q=nothing-matches-this')->assertSee('Showing 0 of 3 events');
    }

    public function test_invalid_filter_values_are_ignored(): void
    {
        Event::factory()->count(2)->create();

        $this->get('/?category=<script>&availability=maybe')
            ->assertOk()
            ->assertSee('Showing 2 of 2 events')
            ->assertDontSee('<script>', false);
    }

    public function test_pages_have_no_inline_event_handlers_and_load_the_module(): void
    {
        $organizer = $this->organizer();
        $event = Event::factory()->for($organizer, 'organizer')->create();

        foreach (['/', "/events/{$event->id}", '/login'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=/i', $html, "Inline handler found on {$url}");
        }
        foreach (['/organizer/events', '/organizer/events/create', "/organizer/events/{$event->id}/edit"] as $url) {
            $html = $this->actingAs($organizer)->get($url)->assertOk()->getContent();
            $this->assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=/i', $html, "Inline handler found on {$url}");
        }
    }

    public function test_javascript_sources_avoid_inline_handlers_globals_and_inner_html(): void
    {
        // Lab 6 adds the Vue explorer: its .js and .vue files follow the same rules.
        $files = array_merge(
            glob(resource_path('js').'/*.js'),
            glob(resource_path('js').'/modules/*.js'),
            glob(resource_path('js').'/vue/*.vue'),
            glob(resource_path('js').'/vue/components/*.vue'),
            glob(resource_path('js').'/vue/services/*.js'),
        );
        $this->assertCount(10, $files);

        foreach ($files as $file) {
            $source = file_get_contents($file);
            $this->assertStringNotContainsString('innerHTML', $source, basename($file));
            $this->assertStringNotContainsString('v-html', $source, basename($file));
            $this->assertStringNotContainsString('window.', str_replace(['window.history', 'window.location', 'window.setTimeout', 'window.clearTimeout', 'window.addEventListener', 'window.removeEventListener'], '', $source), basename($file));
            $this->assertStringNotContainsString('onclick', $source, basename($file));
        }
    }

    public function test_registration_form_keeps_native_constraints_and_enhancement_hooks(): void
    {
        Event::factory()->create();

        $this->actingAs($this->student(['name' => 'Aina Test']))->get('/')
            ->assertSee('Registering as <strong>Aina Test</strong>', false)
            ->assertDontSee('name="name"', false) // Lab 7: name/email come from the account
            ->assertSee('name="attendance_mode" id="mode_in_person" value="in_person" required', false)
            ->assertSee('data-availability-select', false)
            ->assertSee('aria-live="polite"', false)
            ->assertDontSee('novalidate', false);
    }

    public function test_in_person_needs_are_saved_and_online_needs_are_dropped(): void
    {
        $event = Event::factory()->create();

        $this->actingAs($this->student(['email' => 'aina@example.test']))->post('/registrations', [
            'event_id' => $event->id,
            'attendance_mode' => 'in_person', 'accessibility_needs' => 'Wheelchair access', 'terms' => '1',
        ])->assertRedirect('/registrations/confirmation');

        $this->actingAs($this->student(['email' => 'ben@example.test']))->post('/registrations', [
            'event_id' => $event->id,
            'attendance_mode' => 'online', 'accessibility_needs' => 'Should not be stored', 'terms' => '1',
        ])->assertRedirect('/registrations/confirmation');

        $this->assertDatabaseHas('registrations', ['email' => 'aina@example.test', 'accessibility_needs' => 'Wheelchair access']);
        $this->assertDatabaseHas('registrations', ['email' => 'ben@example.test', 'accessibility_needs' => null]);
    }

    public function test_needs_longer_than_300_characters_are_rejected_with_error_summary(): void
    {
        $event = Event::factory()->create();
        $this->actingAs($this->student());

        $this->from('/')->post('/registrations', [
            'event_id' => $event->id,
            'attendance_mode' => 'in_person', 'accessibility_needs' => str_repeat('a', 301), 'terms' => '1',
        ])->assertRedirect('/')->assertSessionHasErrors('accessibility_needs');

        $this->followingRedirects()->from('/')->post('/registrations', [
            'event_id' => $event->id, 'attendance_mode' => 'in_person',
        ])->assertSee('id="error-summary"', false)->assertSee('data-error-summary', false);

        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_event_text_is_escaped_not_inserted_as_html(): void
    {
        Event::factory()->create(['title' => 'Quiz <img src=x onerror=alert(1)>', 'category' => 'Arts']);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('<img src=x onerror=alert(1)>', false)
            ->assertSee('Quiz &lt;img src=x onerror=alert(1)&gt;', false);
    }
}
