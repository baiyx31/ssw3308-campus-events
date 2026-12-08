<?php

namespace Tests\Feature\Api;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Lab 7 Task 6: the role / ownership access matrix.
 *
 * Five actors: guest, student A, student B, the organizer who owns the event,
 * and another organizer. Student A already has a registration for the event.
 * Every row is a DIRECT request (no page, no hidden button), so the server
 * must decide on its own. The same table is in README.md.
 */
class AccessMatrixTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, User|null> */
    private array $actors;

    private Event $event;

    private Event $draft;

    private Registration $registrationOfA;

    protected function setUp(): void
    {
        parent::setUp();

        $owner = $this->organizer(['name' => 'Olivia Owner']);
        $this->actors = [
            'guest' => null,
            'studentA' => $this->student(['name' => 'Student A']),
            'studentB' => $this->student(['name' => 'Student B']),
            'owner' => $owner,
            'otherOrganizer' => $this->organizer(['name' => 'Omar Other']),
        ];

        $this->event = Event::factory()->for($owner, 'organizer')->withCapacity(10)->create();
        $this->draft = Event::factory()->for($owner, 'organizer')->draft()->create();
        $this->registrationOfA = Registration::factory()->for($this->event)->for($this->actors['studentA'])->create();
        $this->event->decrement('remaining_capacity');
    }

    /**
     * @return array<string, array{string, array<string, int>}>
     */
    public static function matrix(): array
    {
        //                                          guest  A    B    owner other
        $rows = [
            'list events' => ['GET events', [200, 200, 200, 200, 200]],
            'event detail' => ['GET event', [200, 200, 200, 200, 200]],
            'draft detail' => ['GET draft', [404, 404, 404, 200, 404]],
            'create event' => ['POST events', [401, 403, 403, 201, 201]],
            'update event' => ['PATCH event', [401, 403, 403, 200, 403]],
            'delete event' => ['DELETE event', [401, 403, 403, 204, 403]],
            'attendee list' => ['GET event registrations', [401, 403, 403, 200, 403]],
            'register' => ['POST event registrations', [401, 409, 201, 403, 403]],
            'register for draft' => ['POST draft registrations', [401, 404, 404, 403, 404]],
            'my registrations' => ['GET me/registrations', [401, 200, 200, 403, 403]],
            "view A's registration" => ['GET registration of A', [401, 200, 403, 200, 403]],
            "cancel A's registration" => ['DELETE registration of A', [401, 204, 403, 403, 403]],
            'who am I' => ['GET me', [401, 200, 200, 200, 200]],
            'web: organizer list' => ['WEB GET organizer events', [302, 403, 403, 200, 200]],
            'web: edit form' => ['WEB GET organizer edit', [302, 403, 403, 200, 403]],
            'web: update' => ['WEB PUT organizer event', [302, 403, 403, 302, 403]],
            'web: delete' => ['WEB DELETE organizer event', [302, 403, 403, 302, 403]],
            'web: register' => ['WEB POST registration', [302, 302, 302, 403, 403]],
            'web: my registrations' => ['WEB GET my registrations', [302, 200, 200, 403, 403]],
        ];

        $cases = [];
        foreach ($rows as $label => [$action, $codes]) {
            foreach (['guest', 'studentA', 'studentB', 'owner', 'otherOrganizer'] as $i => $actor) {
                $cases["{$label} as {$actor}"] = [$action, $actor, $codes[$i]];
            }
        }

        return $cases;
    }

    #[DataProvider('matrix')]
    public function test_access_matrix(string $action, string $actor, int $expected): void
    {
        $user = $this->actors[$actor];
        if ($user !== null) {
            $this->actingAs($user);
        }

        $response = $this->perform($action);
        $response->assertStatus($expected);

        if ($expected === 302 && $actor === 'guest') {
            $response->assertRedirect(route('login'));
        }
        if (in_array($expected, [401, 403, 404], true) && ! str_starts_with($action, 'WEB')) {
            $response->assertJsonStructure(['message', 'status', 'code', 'correlation_id']);
        }
    }

    public function test_student_b_cannot_see_student_a_in_my_registrations(): void
    {
        $this->actingAs($this->actors['studentB'])->getJson('/api/v1/me/registrations')
            ->assertOk()->assertJsonCount(0, 'data');
        $this->actingAs($this->actors['studentA'])->getJson('/api/v1/me/registrations')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $this->registrationOfA->id);
    }

    public function test_denied_actions_change_nothing(): void
    {
        $this->actingAs($this->actors['otherOrganizer'])->patchJson("/api/v1/events/{$this->event->id}", ['title' => 'Hacked'])->assertForbidden();
        $this->actingAs($this->actors['studentB'])->deleteJson("/api/v1/registrations/{$this->registrationOfA->id}")->assertForbidden();
        $this->actingAs($this->actors['otherOrganizer'])->delete(route('organizer.events.destroy', $this->event))->assertForbidden();

        $this->assertNotSame('Hacked', $this->event->fresh()->title);
        $this->assertDatabaseHas('registrations', ['id' => $this->registrationOfA->id]);
        $this->assertDatabaseHas('events', ['id' => $this->event->id]);
    }

    public function test_organizer_dashboard_lists_only_own_events(): void
    {
        Event::factory()->for($this->actors['otherOrganizer'], 'organizer')->create(['title' => 'Omar Only Event']);

        $this->actingAs($this->actors['owner'])->get(route('organizer.events.index'))
            ->assertOk()->assertDontSee('Omar Only Event');
        $this->actingAs($this->actors['otherOrganizer'])->getJson('/api/v1/me/events')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Omar Only Event');
    }

    private function perform(string $action): TestResponse
    {
        $e = $this->event->id;
        $d = $this->draft->id;
        $r = $this->registrationOfA->id;
        $register = ['attendance_mode' => 'online', 'terms' => true];
        $eventData = [
            'title' => 'Matrix Workshop', 'description' => 'Fictional.', 'starts_at' => now()->addMonth()->format('Y-m-d H:i'),
            'venue' => 'Student Centre', 'category' => 'Coding', 'capacity' => 20, 'status' => 'published',
        ];

        return match ($action) {
            'GET events' => $this->getJson('/api/v1/events'),
            'GET event' => $this->getJson("/api/v1/events/{$e}"),
            'GET draft' => $this->getJson("/api/v1/events/{$d}"),
            'POST events' => $this->postJson('/api/v1/events', $eventData),
            'PATCH event' => $this->patchJson("/api/v1/events/{$e}", ['title' => 'Renamed by request']),
            'DELETE event' => $this->deleteJson("/api/v1/events/{$e}"),
            'GET event registrations' => $this->getJson("/api/v1/events/{$e}/registrations"),
            'POST event registrations' => $this->postJson("/api/v1/events/{$e}/registrations", $register),
            'POST draft registrations' => $this->postJson("/api/v1/events/{$d}/registrations", $register),
            'GET me/registrations' => $this->getJson('/api/v1/me/registrations'),
            'GET registration of A' => $this->getJson("/api/v1/registrations/{$r}"),
            'DELETE registration of A' => $this->deleteJson("/api/v1/registrations/{$r}"),
            'GET me' => $this->getJson('/api/v1/me'),
            'WEB GET organizer events' => $this->get('/organizer/events'),
            'WEB GET organizer edit' => $this->get("/organizer/events/{$e}/edit"),
            'WEB PUT organizer event' => $this->put("/organizer/events/{$e}", $eventData),
            'WEB DELETE organizer event' => $this->delete("/organizer/events/{$e}"),
            'WEB POST registration' => $this->post('/registrations', ['event_id' => $e] + $register),
            'WEB GET my registrations' => $this->get('/my/registrations'),
        };
    }
}
