<?php

namespace Tests\Feature\Api;

use App\Models\Event;
use App\Models\Registration;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Lab 7 Tasks 1 + 5: the API uses the same RegistrationService rules and
 * returns 201 / 409 / 422 in the standard JSON shape.
 */
class RegistrationApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_registers_themself_and_gets_201_with_new_capacity(): void
    {
        $sara = $this->student(['name' => 'Sara Student', 'email' => 'sara@example.test']);
        $event = Event::factory()->withCapacity(5)->create(['title' => 'Robot Build']);

        $this->actingAs($sara)->postJson("/api/v1/events/{$event->id}/registrations", [
            'attendance_mode' => 'online',
            'terms' => true,
            // Tampering attempt: these are not accepted fields and are ignored.
            'name' => 'Someone Else', 'email' => 'victim@example.test', 'user_id' => 999,
        ])->assertCreated()
            ->assertJsonPath('message', 'Registration confirmed for Robot Build.')
            ->assertJsonPath('data.name', 'Sara Student')
            ->assertJsonPath('data.email', 'sara@example.test')
            ->assertJsonPath('data.user_id', $sara->id)
            ->assertJsonPath('data.event.remaining', 4);

        $this->assertDatabaseMissing('registrations', ['email' => 'victim@example.test']);
        $this->assertSame(4, $event->fresh()->remaining_capacity);
    }

    public function test_validation_errors_use_field_keys_and_the_standard_shape(): void
    {
        $event = Event::factory()->create();

        $this->actingAs($this->student())->postJson("/api/v1/events/{$event->id}/registrations", [
            'attendance_mode' => 'teleport', 'accessibility_needs' => str_repeat('a', 301),
        ])->assertStatus(422)
            ->assertJsonStructure(['message', 'status', 'code', 'correlation_id', 'errors'])
            ->assertJsonValidationErrors(['attendance_mode', 'accessibility_needs', 'terms']);

        $this->assertSame(0, Registration::count());
    }

    public function test_full_and_duplicate_registrations_return_409_and_keep_seats_correct(): void
    {
        $event = Event::factory()->withCapacity(1)->create();
        $first = $this->student();
        $payload = ['attendance_mode' => 'online', 'terms' => true];

        $this->actingAs($first)->postJson("/api/v1/events/{$event->id}/registrations", $payload)->assertCreated();
        $this->actingAs($first)->postJson("/api/v1/events/{$event->id}/registrations", $payload)
            ->assertStatus(409)->assertJsonPath('code', 'conflict')->assertJsonPath('message', 'You are already registered for this event.');
        $this->actingAs($this->student())->postJson("/api/v1/events/{$event->id}/registrations", $payload)
            ->assertStatus(409)->assertJsonPath('message', 'Sorry, this event is full.');

        $this->assertSame(1, Registration::count());
        $this->assertSame(0, $event->fresh()->remaining_capacity);
    }

    public function test_online_needs_are_dropped_by_the_service_not_the_controller(): void
    {
        $event = Event::factory()->create();

        $this->actingAs($this->student())->postJson("/api/v1/events/{$event->id}/registrations", [
            'attendance_mode' => 'online', 'accessibility_needs' => 'Should not be stored', 'terms' => true,
        ])->assertCreated()->assertJsonPath('data.accessibility_needs', null);
    }

    public function test_cancelling_gives_the_seat_back(): void
    {
        $sara = $this->student();
        $event = Event::factory()->withCapacity(3)->create();
        $id = $this->actingAs($sara)->postJson("/api/v1/events/{$event->id}/registrations", ['attendance_mode' => 'online', 'terms' => true])
            ->json('data.id');

        $this->actingAs($sara)->deleteJson("/api/v1/registrations/{$id}")->assertNoContent();
        $this->assertSame(3, $event->fresh()->remaining_capacity);
        $this->actingAs($sara)->getJson("/api/v1/registrations/{$id}")->assertNotFound();
    }

    public function test_database_unique_key_blocks_the_same_account_twice(): void
    {
        $sara = $this->student();
        $event = Event::factory()->create();
        Registration::factory()->for($event)->for($sara)->create();

        $this->expectException(UniqueConstraintViolationException::class);
        Registration::factory()->for($event)->for($sara)->create(['email' => 'other-address@example.test']);
    }
}
