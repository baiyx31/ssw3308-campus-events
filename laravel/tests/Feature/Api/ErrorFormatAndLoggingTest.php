<?php

namespace Tests\Feature\Api;

use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event as EventBus;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

/**
 * Lab 7 Task 5: consistent 401/403/404/409/422 JSON, correlation IDs on
 * responses and logs, and logs that contain ids but no secrets or bodies.
 */
class ErrorFormatAndLoggingTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<MessageLogged> */
    private array $logged = [];

    protected function setUp(): void
    {
        parent::setUp();
        EventBus::listen(MessageLogged::class, function (MessageLogged $message) {
            $this->logged[] = $message;
        });
    }

    public function test_every_error_status_has_the_same_json_shape(): void
    {
        $owner = $this->organizer();
        $event = Event::factory()->for($owner, 'organizer')->withCapacity(1)->create();
        $event->forceFill(['remaining_capacity' => 0])->save();

        $responses = [
            401 => $this->getJson('/api/v1/me'),
            404 => $this->getJson('/api/v1/events/999999'),
            422 => $this->getJson('/api/v1/events?sort=nope'),
        ];
        $responses[403] = $this->actingAs($this->organizer())->patchJson("/api/v1/events/{$event->id}", ['title' => 'X']);
        $responses[409] = $this->actingAs($this->student())->postJson("/api/v1/events/{$event->id}/registrations", ['attendance_mode' => 'online', 'terms' => true]);

        $codes = [401 => 'unauthenticated', 403 => 'forbidden', 404 => 'not_found', 409 => 'conflict', 422 => 'validation_failed'];
        foreach ($responses as $status => $response) {
            $response->assertStatus($status)
                ->assertJsonStructure(['message', 'status', 'code', 'correlation_id'])
                ->assertJsonPath('status', $status)
                ->assertJsonPath('code', $codes[$status])
                ->assertJsonPath('correlation_id', $response->headers->get('X-Correlation-ID'));
            $this->assertArrayNotHasKey('exception', $response->json());
            $this->assertArrayNotHasKey('trace', $response->json());
        }
        $this->assertStringNotContainsString('App\\Models', $responses[404]->getContent());
    }

    public function test_server_errors_hide_the_exception_even_when_debug_is_on(): void
    {
        config(['app.debug' => true]);
        Route::middleware('api')->get('/api/v1/test-boom', fn () => throw new RuntimeException('SQLSTATE secret-db-password at /var/www/app.php'));

        $response = $this->getJson('/api/v1/test-boom')->assertStatus(500)
            ->assertJsonPath('code', 'server_error')
            ->assertJsonPath('message', 'Something went wrong on our side.');

        $this->assertStringNotContainsString('secret-db-password', $response->getContent());
        $this->assertStringNotContainsString('trace', $response->getContent());
        $this->assertStringNotContainsString('.php', $response->getContent());
    }

    public function test_correlation_id_is_reused_when_safe_and_replaced_when_not(): void
    {
        $this->getJson('/api/v1/events', ['X-Correlation-ID' => 'lab7-test-12345'])
            ->assertHeader('X-Correlation-ID', 'lab7-test-12345');

        $id = $this->getJson('/api/v1/events', ['X-Correlation-ID' => "bad\nvalue<script>"])->headers->get('X-Correlation-ID');
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $id);

        $this->get('/')->assertHeader('X-Correlation-ID'); // Blade pages too
    }

    public function test_logs_have_operation_user_and_resource_ids_but_no_secrets_or_bodies(): void
    {
        $sara = $this->student(['email' => 'sara.private@example.test']);
        $event = Event::factory()->create();

        $response = $this->actingAs($sara)->postJson("/api/v1/events/{$event->id}/registrations", [
            'attendance_mode' => 'in_person', 'accessibility_needs' => 'Private health note', 'terms' => true,
        ], ['X-Correlation-ID' => 'lab7-log-check-1'])->assertCreated();

        $created = collect($this->logged)->firstWhere('message', 'registration.created');
        $this->assertNotNull($created);
        $this->assertSame('lab7-log-check-1', $created->context['correlation_id']);
        $this->assertSame($sara->id, $created->context['user_id']);
        $this->assertSame($event->id, $created->context['event_id']);
        $this->assertSame($response->json('data.id'), $created->context['registration_id']);

        $this->actingAs($this->organizer())->deleteJson("/api/v1/events/{$event->id}")->assertForbidden();
        $denied = collect($this->logged)->firstWhere('message', 'api.forbidden');
        $this->assertSame('api.v1.events.destroy', $denied->context['operation']);
        $this->assertSame(['event' => $event->id], $denied->context['resource_ids']);

        $everything = json_encode(array_map(fn (MessageLogged $m) => [$m->message, $m->context], $this->logged));
        foreach (['sara.private@example.test', 'Private health note', 'password', session()->getId()] as $secret) {
            $this->assertStringNotContainsString($secret, $everything);
        }
    }
}
