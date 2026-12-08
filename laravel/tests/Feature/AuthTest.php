<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Lab 7 Task 3: session login and logout.
 */
class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_works_and_regenerates_the_session_id(): void
    {
        $sara = $this->student(['email' => 'sara@example.test', 'password' => 'correct-horse-1']);
        $this->get('/login')->assertOk()->assertSee('Log in');
        $before = session()->getId();

        $this->post('/login', ['email' => 'sara@example.test', 'password' => 'correct-horse-1'])
            ->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($sara);
        $this->assertNotSame($before, session()->getId());
    }

    public function test_organizer_lands_on_their_events(): void
    {
        $this->organizer(['email' => 'olivia@example.test', 'password' => 'correct-horse-2']);

        $this->post('/login', ['email' => 'olivia@example.test', 'password' => 'correct-horse-2'])
            ->assertRedirect(route('organizer.events.index'));
    }

    public function test_wrong_password_and_unknown_email_get_the_same_message(): void
    {
        $this->student(['email' => 'sara@example.test', 'password' => 'correct-horse-1']);

        $wrongPassword = $this->from('/login')->post('/login', ['email' => 'sara@example.test', 'password' => 'nope-nope-1']);
        $wrongPassword->assertRedirect('/login')->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);
        $first = session('errors')->get('email');

        $unknown = $this->from('/login')->post('/login', ['email' => 'nobody@example.test', 'password' => 'nope-nope-1']);
        $unknown->assertRedirect('/login')->assertSessionHasErrors('email');

        $this->assertSame($first, session('errors')->get('email'));
        $this->assertGuest();
    }

    public function test_logout_invalidates_the_session_and_changes_the_csrf_token(): void
    {
        $sara = $this->student();
        $this->actingAs($sara)->get('/');
        $session = session()->getId();
        $token = session()->token();

        $this->post('/logout')->assertRedirect(route('home'));

        $this->assertGuest();
        $this->assertNotSame($session, session()->getId());
        $this->assertNotSame($token, session()->token());
        $this->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_logged_in_users_are_sent_away_from_the_login_page(): void
    {
        $this->actingAs($this->student())->get('/login')->assertRedirect(route('home'));
    }

    public function test_role_cannot_be_set_by_mass_assignment(): void
    {
        $user = new User(['name' => 'X', 'email' => 'x@example.test', 'password' => 'secret-123', 'role' => 'organizer']);
        $this->assertNull($user->role);
    }
}
