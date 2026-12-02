<?php

namespace Tests\Feature;

use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Lab 3 behaviour, still required after Lab 4 moved the data into MySQL.
 */
class EventPageTest extends TestCase
{
    use RefreshDatabase;

    private Event $event;

    protected function setUp(): void
    {
        parent::setUp();
        $this->event = Event::factory()->withCapacity(10)->create([
            'title' => 'Campus Music Festival',
            'venue' => 'Main University Hall',
        ]);
    }

    private function validRegistration(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Alex Tan',
            'email' => 'alex.tan@example.test',
            'event_id' => $this->event->id,
            'attendance_mode' => 'in_person',
            'terms' => '1',
        ], $overrides);
    }

    public function test_event_list_returns_200(): void
    {
        Event::factory()->draft()->create(['title' => 'Secret Draft Event']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Campus Music Festival')
            ->assertDontSee('Secret Draft Event');
    }

    public function test_known_event_detail_returns_200(): void
    {
        $this->get(route('events.show', $this->event))
            ->assertOk()
            ->assertSee('Campus Music Festival')
            ->assertSee('Main University Hall');
    }

    public function test_unknown_event_detail_returns_404(): void
    {
        $this->get('/events/999999')
            ->assertNotFound()
            ->assertSee('Sorry, we could not find that page');
    }

    public function test_draft_event_detail_returns_404(): void
    {
        $draft = Event::factory()->draft()->create();

        $this->get(route('events.show', $draft))->assertNotFound();
    }

    public function test_non_numeric_event_id_returns_404(): void
    {
        $this->get('/events/abc')->assertNotFound();
    }

    public function test_invalid_registration_redirects_back_with_errors(): void
    {
        $this->from(route('home'))
            ->post(route('registrations.store'), $this->validRegistration([
                'name' => '',
                'email' => 'not-an-email',
                'event_id' => 999999,
                'attendance_mode' => 'teleport',
                'terms' => null,
            ]))
            ->assertStatus(302)
            ->assertRedirect(route('home'))
            ->assertSessionHasErrors(['name', 'email', 'event_id', 'attendance_mode', 'terms'])
            ->assertSessionHasInput('email', 'not-an-email');

        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_invalid_registration_never_reaches_confirmation(): void
    {
        $this->from(route('home'))
            ->followingRedirects()
            ->post(route('registrations.store'), $this->validRegistration(['email' => '']))
            ->assertOk()
            ->assertSee('Please fix the following')
            ->assertDontSee('Registration confirmed');
    }

    public function test_valid_registration_shows_confirmation(): void
    {
        $this->followingRedirects()
            ->post(route('registrations.store'), $this->validRegistration())
            ->assertOk()
            ->assertSee('Registration confirmed')
            ->assertSee('Alex Tan')
            ->assertSee('Campus Music Festival');
    }

    public function test_confirmation_page_without_valid_submit_redirects_home(): void
    {
        $this->get(route('registrations.confirmation'))->assertRedirect(route('home'));
    }

    public function test_user_input_is_escaped_in_output(): void
    {
        $this->followingRedirects()
            ->post(route('registrations.store'), $this->validRegistration(['name' => '<script>alert(1)</script>']))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }
}
