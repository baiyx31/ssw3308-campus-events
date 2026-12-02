<?php

namespace Tests\Feature;

use Tests\TestCase;

class EventPageTest extends TestCase
{
    private function validRegistration(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Alex Tan',
            'email' => 'alex.tan@example.test',
            'event_id' => 1,
            'attendance_mode' => 'in_person',
            'terms' => '1',
        ], $overrides);
    }

    public function test_event_list_returns_200(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Tech Hackathon 2026')
            ->assertSee('Campus Music Festival')
            ->assertSee('Sports Day');
    }

    public function test_known_event_detail_returns_200(): void
    {
        $this->get('/events/2')
            ->assertOk()
            ->assertSee('Campus Music Festival')
            ->assertSee('Main University Hall');
    }

    public function test_unknown_event_detail_returns_404(): void
    {
        $this->get('/events/999')
            ->assertNotFound()
            ->assertSee('Sorry, we could not find that page');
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
                'event_id' => 999,
                'attendance_mode' => 'teleport',
                'terms' => null,
            ]))
            ->assertStatus(302)
            ->assertRedirect(route('home'))
            ->assertSessionHasErrors(['name', 'email', 'event_id', 'attendance_mode', 'terms'])
            ->assertSessionHasInput('email', 'not-an-email')
            ->assertSessionMissing('registration');
    }

    public function test_invalid_registration_never_reaches_confirmation(): void
    {
        $this->from(route('home'))
            ->followingRedirects()
            ->post(route('registrations.store'), $this->validRegistration(['email' => '']))
            ->assertOk()
            ->assertSee('Please fix the following')
            ->assertDontSee('Registration received');
    }

    public function test_valid_registration_shows_confirmation(): void
    {
        $this->post(route('registrations.store'), $this->validRegistration())
            ->assertRedirect(route('registrations.confirmation'));

        $this->followingRedirects()
            ->post(route('registrations.store'), $this->validRegistration())
            ->assertOk()
            ->assertSee('Registration received')
            ->assertSee('Alex Tan')
            ->assertSee('Tech Hackathon 2026');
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
