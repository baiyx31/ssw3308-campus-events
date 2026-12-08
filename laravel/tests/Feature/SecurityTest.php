<?php

namespace Tests\Feature;

use App\Http\Middleware\SecurityHeaders;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\Event;
use App\Models\Registration;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use RuntimeException;
use Tests\TestCase;

/**
 * Lab 8: security review tests. Every test sends the request directly, as an
 * attacker would (no page, no hidden button, no JavaScript checks).
 * The Lab 7 access matrix (tests/Feature/Api/AccessMatrixTest.php) is re-run
 * in the same `php artisan test` run; see docs/evidence/lab8/.
 */
class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private const EVENT_FIELDS = [
        'title' => 'Security Workshop',
        'description' => 'Hands-on session.',
        'starts_at' => '2027-01-20 10:00:00',
        'venue' => 'Library Seminar Room',
        'category' => 'Coding',
        'capacity' => 20,
        'status' => 'published',
    ];

    /** Laravel skips the CSRF check while running unit tests; turn it back on. */
    private function withRealCsrfCheck(): void
    {
        $this->app->bind(ValidateCsrfToken::class, fn ($app) => new class($app, $app['encrypter']) extends ValidateCsrfToken
        {
            protected function runningUnitTests()
            {
                return false;
            }
        });
    }

    // ---- Task 2: CSRF, escaping, allowlists -------------------------------------------------

    public function test_post_without_csrf_token_is_rejected_with_419(): void
    {
        $this->withRealCsrfCheck();
        $student = $this->student();
        $event = Event::factory()->create();

        $this->actingAs($student)
            ->post(route('registrations.store'), ['event_id' => $event->id, 'attendance_mode' => 'in_person', 'terms' => '1'])
            ->assertStatus(419);

        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_api_write_without_csrf_token_is_rejected_with_419_json(): void
    {
        $this->withRealCsrfCheck();
        $owner = $this->organizer();
        $event = Event::factory()->for($owner, 'organizer')->create(['title' => 'Original Title']);

        $this->actingAs($owner)
            ->withHeader('Referer', config('app.url'))
            ->patchJson("/api/v1/events/{$event->id}", ['title' => 'Changed Title'])
            ->assertStatus(419)
            ->assertJsonPath('code', 'csrf_token_mismatch');

        $this->assertSame('Original Title', $event->fresh()->title);
    }

    public function test_post_with_valid_csrf_token_still_works(): void
    {
        $this->withRealCsrfCheck();
        $student = $this->student();
        $event = Event::factory()->create();

        $this->actingAs($student)
            ->withSession(['_token' => 'known-token'])
            ->post(route('registrations.store'), ['_token' => 'known-token', 'event_id' => $event->id, 'attendance_mode' => 'in_person', 'terms' => '1'])
            ->assertRedirect();

        $this->assertDatabaseCount('registrations', 1);
    }

    public function test_script_in_event_title_is_escaped_in_blade(): void
    {
        $event = Event::factory()->create([
            'title' => '<script>alert("xss")</script> Night',
            'description' => '<img src=x onerror=alert(1)>',
        ]);

        $page = $this->get(route('events.show', $event))->assertOk()->getContent();

        $this->assertStringNotContainsString('<script>alert("xss")</script>', $page);
        $this->assertStringNotContainsString('<img src=x onerror', $page);
        $this->assertStringContainsString('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt; Night', $page);
    }

    public function test_source_has_no_v_html_and_no_unescaped_blade_output(): void
    {
        $vue = $this->filesUnder(resource_path('js'), ['vue', 'js']);
        $blade = $this->filesUnder(resource_path('views'), ['php']);
        $this->assertNotEmpty($vue);
        $this->assertNotEmpty($blade);

        foreach ($vue as $file) {
            $this->assertStringNotContainsString('v-html', file_get_contents($file), $file);
            $this->assertStringNotContainsString('innerHTML', file_get_contents($file), $file);
        }
        foreach ($blade as $file) {
            $this->assertStringNotContainsString('{!!', file_get_contents($file), $file);
        }
    }

    public function test_server_controlled_fields_cannot_be_mass_assigned(): void
    {
        $owner = $this->organizer();
        $other = $this->organizer();

        $id = $this->actingAs($owner)->postJson('/api/v1/events', self::EVENT_FIELDS + [
            'organizer_id' => $other->id,
            'remaining_capacity' => 9999,
            'id' => 777,
            'role' => 'organizer',
        ])->assertCreated()->json('data.id');

        $event = Event::findOrFail($id);
        $this->assertNotSame(777, $event->id);
        $this->assertSame($owner->id, $event->organizer_id);
        $this->assertSame(20, $event->remaining_capacity);
    }

    public function test_form_request_rejects_wrong_types_lengths_and_ranges(): void
    {
        $owner = $this->organizer();

        $this->actingAs($owner)->postJson('/api/v1/events', [
            'title' => str_repeat('a', 151),
            'description' => ['not', 'a', 'string'],
            'starts_at' => 'next blursday',
            'venue' => '',
            'category' => 'Hacking',
            'capacity' => 0,
            'status' => 'archived',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['title', 'description', 'starts_at', 'venue', 'category', 'capacity', 'status']);

        $this->actingAs($owner)->postJson('/api/v1/events', ['capacity' => 5001] + self::EVENT_FIELDS)
            ->assertStatus(422)->assertJsonValidationErrors(['capacity']);

        $this->assertDatabaseCount('events', 0);
    }

    public function test_sql_characters_in_search_are_treated_as_text(): void
    {
        Event::factory()->create(['title' => "Rock 'n' Roll Night"]);
        Event::factory()->create(['title' => 'Chess Clinic']);

        $this->getJson('/api/v1/events?filter[q]='.urlencode("' OR 1=1 -- "))
            ->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/events?filter[q]='.urlencode("Rock 'n'"))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', "Rock 'n' Roll Night");
        $this->assertDatabaseCount('events', 2);
    }

    // ---- Task 3: sessions, throttling, ID tampering -----------------------------------------

    public function test_login_is_locked_after_five_failed_attempts_even_with_the_right_password(): void
    {
        $student = $this->student(['email' => 'throttle.me@example.test']);

        for ($i = 0; $i < LoginRequest::MAX_ATTEMPTS; $i++) {
            $this->post(route('login.store'), ['email' => 'throttle.me@example.test', 'password' => 'wrong-'.$i])
                ->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);
        }

        $this->post(route('login.store'), ['email' => 'throttle.me@example.test', 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertStringContainsString('Too many login attempts', session('errors')->first('email'));
        $this->assertGuest();

        // Another account from the same IP is not locked.
        $this->student(['email' => 'other.student@example.test']);
        $this->post(route('login.store'), ['email' => 'other.student@example.test', 'password' => 'password'])
            ->assertRedirect(route('home'));
        $this->assertAuthenticated();
        $this->assertNotNull($student);
    }

    public function test_login_route_has_a_per_ip_limit(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->post(route('login.store'), ['email' => "user{$i}@example.test", 'password' => 'wrong']);
        }

        $this->post(route('login.store'), ['email' => 'user99@example.test', 'password' => 'wrong'])
            ->assertStatus(429);
    }

    public function test_api_has_a_rate_limit_with_the_same_error_shape(): void
    {
        for ($i = 0; $i < 120; $i++) {
            $this->getJson('/api/v1/events?per_page=1')->assertOk();
        }

        $this->getJson('/api/v1/events?per_page=1')
            ->assertStatus(429)
            ->assertJsonPath('code', 'too_many_requests')
            ->assertHeader('Retry-After');
    }

    public function test_old_session_cookie_is_useless_after_logout(): void
    {
        // The file driver keeps sessions outside PHP memory, like on a real server.
        config(['session.driver' => 'file']);
        $this->app['session']->forgetDrivers();
        $this->student(['email' => 'sara.test@example.test']);
        $name = config('session.cookie');

        // Like a real browser: keep the session cookie between requests, and
        // forget the logged-in user cached in memory before every request.
        $guestCookie = $this->sessionCookie($this->get(route('login')));

        $login = $this->freshCall('POST', route('login.store'), ['email' => 'sara.test@example.test', 'password' => 'password'], $guestCookie);
        $login->assertRedirect(route('home'));
        $userCookie = $this->sessionCookie($login);
        $userSessionId = $this->app['session.store']->getId();
        $this->assertFileExists(storage_path('framework/sessions/'.$userSessionId));
        $this->assertNotSame($guestCookie, $userCookie, 'login must issue a new session ID');

        // The guest cookie from before login is not logged in (session fixation).
        $this->freshCall('GET', route('my.registrations'), [], $guestCookie)->assertRedirect(route('login'));
        $this->freshCall('GET', route('my.registrations'), [], $userCookie)->assertOk();

        $this->freshCall('POST', route('logout'), [], $userCookie)->assertRedirect(route('home'));
        $this->assertFileDoesNotExist(storage_path('framework/sessions/'.$userSessionId), 'logout must destroy the old session');

        // Replaying the cookie from before logout must not work any more.
        $this->freshCall('GET', route('my.registrations'), [], $userCookie)->assertRedirect(route('login'));
        $this->freshCall('GET', '/api/v1/me', [], $userCookie, ['HTTP_ACCEPT' => 'application/json', 'HTTP_REFERER' => config('app.url')])->assertStatus(401);
        $this->assertNotNull($name);
    }

    private function sessionCookie(TestResponse $response): string
    {
        $cookie = collect($response->headers->getCookies())->first(fn ($c) => $c->getName() === config('session.cookie'));
        $this->assertNotNull($cookie);

        return $cookie->getValue();
    }

    private function freshCall(string $method, string $uri, array $data, string $sessionCookie, array $server = []): TestResponse
    {
        $this->app['auth']->forgetGuards();
        $this->app['session']->forgetDrivers(); // a new, empty session object per request
        $this->app->forgetInstance('session.store');

        return $this->call($method, $uri, $data, [config('session.cookie') => $sessionCookie], [], $server);
    }

    public function test_session_cookie_is_http_only_same_site_and_secure_when_configured(): void
    {
        config(['session.secure' => true]);

        $cookie = collect($this->get('/')->headers->getCookies())
            ->first(fn ($c) => $c->getName() === config('session.cookie'));

        $this->assertNotNull($cookie);
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertTrue($cookie->isSecure());
        $this->assertSame('lax', $cookie->getSameSite());
    }

    public function test_session_cookie_defaults_to_secure_in_production(): void
    {
        $config = $this->evaluateConfigWithEnv('session.php', ['APP_ENV' => 'production', 'SESSION_SECURE_COOKIE' => null]);
        $this->assertTrue($config['secure']);

        $config = $this->evaluateConfigWithEnv('session.php', ['APP_ENV' => 'local', 'SESSION_SECURE_COOKIE' => null]);
        $this->assertFalse($config['secure']);
    }

    public function test_student_cannot_read_or_cancel_another_students_registration_by_changing_the_id(): void
    {
        $a = $this->student();
        $b = $this->student();
        $event = Event::factory()->withCapacity(5)->create();
        $registrationOfA = Registration::factory()->for($event)->for($a)->create();

        $this->actingAs($b)->getJson("/api/v1/registrations/{$registrationOfA->id}")->assertForbidden();
        $this->actingAs($b)->deleteJson("/api/v1/registrations/{$registrationOfA->id}")->assertForbidden();
        $this->actingAs($b)->get(route('registrations.confirmation', ['registration' => $registrationOfA->id]))
            ->assertDontSee($registrationOfA->email);
        $this->actingAs($b)->getJson('/api/v1/me/registrations')->assertOk()->assertJsonCount(0, 'data');

        $this->assertDatabaseHas('registrations', ['id' => $registrationOfA->id]);
    }

    public function test_organizer_cannot_change_another_organizers_event_by_changing_the_id(): void
    {
        $owner = $this->organizer();
        $intruder = $this->organizer();
        $event = Event::factory()->for($owner, 'organizer')->create(['title' => 'Owner Event']);

        $this->actingAs($intruder)->patchJson("/api/v1/events/{$event->id}", ['title' => 'Hijacked'])->assertForbidden();
        $this->actingAs($intruder)->deleteJson("/api/v1/events/{$event->id}")->assertForbidden();
        $this->actingAs($intruder)->put(route('organizer.events.update', $event), ['title' => 'Hijacked'] + self::EVENT_FIELDS)->assertForbidden();
        $this->actingAs($intruder)->delete(route('organizer.events.destroy', $event))->assertForbidden();
        $this->actingAs($intruder)->getJson("/api/v1/events/{$event->id}/registrations")->assertForbidden();

        $this->assertSame('Owner Event', $event->fresh()->title);
    }

    public function test_database_unique_key_blocks_a_duplicate_even_without_the_service(): void
    {
        $student = $this->student();
        $event = Event::factory()->create();
        Registration::factory()->for($event)->for($student)->create();

        $this->expectException(QueryException::class);

        // Skips RegistrationService on purpose: MySQL must still refuse.
        Registration::factory()->for($event)->for($student)->create(['email' => 'different@example.test']);
    }

    // ---- Production behaviour ---------------------------------------------------------------

    public function test_with_debug_off_errors_show_no_trace_on_pages_or_api(): void
    {
        config(['app.debug' => false]);
        Route::middleware('web')->get('/test-boom-page', fn () => throw new RuntimeException('secret-db-password in /var/www/app.php'));
        Route::middleware('api')->get('/api/v1/test-boom', fn () => throw new RuntimeException('secret-db-password in /var/www/app.php'));

        foreach (['/test-boom-page', '/api/v1/test-boom'] as $url) {
            $body = $this->get($url)->assertStatus(500)->getContent();
            $this->assertStringNotContainsString('secret-db-password', $body, $url);
            $this->assertStringNotContainsString('RuntimeException', $body, $url);
            $this->assertStringNotContainsString('/var/www', $body, $url);
        }
    }

    public function test_error_pages_have_no_inline_styles_blocked_by_the_csp(): void
    {
        $owner = $this->organizer();
        $event = Event::factory()->for($owner, 'organizer')->create();

        $page = $this->actingAs($this->organizer())->get(route('organizer.events.edit', $event))
            ->assertForbidden()->assertSee('Not allowed')->getContent();

        $this->assertStringNotContainsString('<style', $page);
        $this->assertStringNotContainsString('style="', $page);
    }

    public function test_security_headers_are_sent(): void
    {
        $this->get('/')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Content-Security-Policy', SecurityHeaders::CSP);

        $this->getJson('/api/v1/events')->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    // ---- Task 4: secrets out of source control ----------------------------------------------

    public function test_gitignore_keeps_env_databases_dumps_logs_and_dependencies_out(): void
    {
        $ignore = file_get_contents(base_path('.gitignore'));

        foreach (['.env', '/vendor', '/node_modules', '*.log', '*.sql', '*.sqlite', '/storage/logs/*', '/public/build', '/auth.json'] as $pattern) {
            $this->assertMatchesRegularExpression('/^'.preg_quote($pattern, '/').'$/m', $ignore, "missing {$pattern}");
        }
    }

    public function test_env_example_has_placeholders_only(): void
    {
        $lines = file(base_path('.env.example'), FILE_IGNORE_NEW_LINES);
        $values = [];
        foreach ($lines as $line) {
            if (preg_match('/^([A-Z0-9_]+)=(.*)$/', $line, $m)) {
                $values[$m[1]] = trim($m[2], '"');
            }
        }

        $this->assertSame('', $values['APP_KEY']);
        $this->assertSame('', $values['DB_PASSWORD']);
        foreach ($values as $key => $value) {
            if (preg_match('/PASSWORD|SECRET|TOKEN|_KEY$/', $key) && $key !== 'APP_KEY') {
                $this->assertContains($value, ['', 'null'], "{$key} must be empty in .env.example");
            }
        }
        $this->assertArrayHasKey('SANCTUM_STATEFUL_DOMAINS', $values);
    }

    public function test_deployment_checklist_turns_debug_off(): void
    {
        $checklist = file_get_contents(base_path('deployment-checklist.md'));

        foreach (['APP_ENV=production', 'APP_DEBUG=false', 'SESSION_SECURE_COOKIE=true', 'TRUSTED_PROXIES', 'TRUSTED_HOSTS', 'HTTPS', 'config:cache', 'migrate --force', 'backup', 'Rollback'] as $needle) {
            $this->assertStringContainsStringIgnoringCase($needle, $checklist);
        }
        $this->assertStringNotContainsString('APP_DEBUG=true', $checklist);
    }

    // ---- helpers ----------------------------------------------------------------------------

    /** @return list<string> */
    private function filesUnder(string $dir, array $extensions): array
    {
        $files = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)) as $file) {
            if (in_array($file->getExtension(), $extensions, true)) {
                $files[] = $file->getPathname();
            }
        }

        return $files;
    }

    /** Evaluate a config file with some environment variables changed, then put them back. */
    private function evaluateConfigWithEnv(string $file, array $env): array
    {
        $old = [];
        foreach ($env as $key => $value) {
            $old[$key] = [$_ENV[$key] ?? null, $_SERVER[$key] ?? null, getenv($key)];
            if ($value === null) {
                unset($_ENV[$key], $_SERVER[$key]);
                putenv($key);
            } else {
                $_ENV[$key] = $_SERVER[$key] = $value;
                putenv("{$key}={$value}");
            }
        }

        try {
            return require config_path($file);
        } finally {
            foreach ($old as $key => [$e, $s, $g]) {
                $e === null ? $_ENV[$key] = null : $_ENV[$key] = $e;
                if ($e === null) {
                    unset($_ENV[$key]);
                }
                $s === null ? null : $_SERVER[$key] = $s;
                if ($s === null) {
                    unset($_SERVER[$key]);
                }
                $g === false ? putenv($key) : putenv("{$key}={$g}");
            }
        }
    }
}
