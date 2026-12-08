<?php

namespace Tests\Feature;

use App\Exceptions\RegistrationRejected;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use App\Services\RegistrationService;
use Database\Factories\EventFactory;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class EventCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $sam;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = $this->organizer();
        $this->sam = $this->student(['name' => 'Sam Lee', 'email' => 'sam.lee@example.test']);
    }

    /** Event owned by $this->owner. */
    private function ownEvent(): EventFactory
    {
        return Event::factory()->for($this->owner, 'organizer');
    }

    private function validEvent(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Robotics Showcase',
            'description' => 'Student robots on display.',
            'starts_at' => now()->addMonth()->format('Y-m-d\TH:i'),
            'venue' => 'Student Centre',
            'category' => 'Career',
            'capacity' => 30,
            'status' => 'published',
        ], $overrides);
    }

    private function registrationFor(Event $event, array $overrides = []): array
    {
        return array_merge([
            'event_id' => $event->id,
            'attendance_mode' => 'online',
            'terms' => '1',
        ], $overrides);
    }

    // ---------- Read ----------

    public function test_index_is_paginated_and_keeps_filters(): void
    {
        $this->ownEvent()->count(7)->create(['venue' => 'Library Seminar Room']);
        $this->ownEvent()->count(3)->draft()->create(['venue' => 'Library Seminar Room']);

        $response = $this->actingAs($this->owner)->get(route('organizer.events.index', ['status' => 'published', 'q' => 'Library']));

        $response->assertOk()->assertSee('of 7 events');
        $this->assertSame(5, $response->viewData('events')->count());
        // The "next page" link must keep both filters.
        $response->assertSee('status=published', false)->assertSee('q=Library', false);
    }

    public function test_show_displays_event_and_registrations(): void
    {
        $event = $this->ownEvent()->create(['title' => 'Chess Night']);
        Registration::factory()->for($event)->create(['name' => 'Jordan Lim']);

        $this->actingAs($this->owner)->get(route('organizer.events.show', $event))
            ->assertOk()->assertSee('Chess Night')->assertSee('Jordan Lim');
    }

    // ---------- Create ----------

    public function test_store_creates_event_with_full_free_seats(): void
    {
        $this->actingAs($this->owner)->post(route('organizer.events.store'), $this->validEvent())
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('events', [
            'title' => 'Robotics Showcase', 'capacity' => 30, 'remaining_capacity' => 30,
        ]);
    }

    public function test_store_rejects_invalid_input_and_repopulates_form(): void
    {
        $this->actingAs($this->owner)->from(route('organizer.events.create'))
            ->post(route('organizer.events.store'), $this->validEvent([
                'title' => '', 'capacity' => 0, 'status' => 'hidden', 'starts_at' => 'not a date',
            ]))
            ->assertRedirect(route('organizer.events.create'))
            ->assertSessionHasErrors(['title', 'capacity', 'status', 'starts_at'])
            ->assertSessionHasInput('venue', 'Student Centre');

        $this->assertDatabaseCount('events', 0);
    }

    // ---------- Update ----------

    public function test_update_changes_event_and_recalculates_free_seats(): void
    {
        $event = $this->ownEvent()->withCapacity(10)->create();
        app(RegistrationService::class)->register($event->id, $this->student(), ['attendance_mode' => 'online']);

        $this->actingAs($this->owner)->put(route('organizer.events.update', $event), $this->validEvent(['title' => 'Renamed', 'capacity' => 20]))
            ->assertRedirect(route('organizer.events.show', $event))
            ->assertSessionHas('success');

        $event->refresh();
        $this->assertSame('Renamed', $event->title);
        $this->assertSame(19, $event->remaining_capacity);
    }

    public function test_update_rejects_capacity_below_registrations(): void
    {
        $event = $this->ownEvent()->withCapacity(5)->create();
        $service = app(RegistrationService::class);
        foreach (['a', 'b', 'c'] as $who) {
            $service->register($event->id, $this->student(['email' => $who.'@example.test']), ['attendance_mode' => 'online']);
        }

        $this->actingAs($this->owner)->from(route('organizer.events.edit', $event))
            ->put(route('organizer.events.update', $event), $this->validEvent(['capacity' => 2]))
            ->assertSessionHasErrors('capacity');

        $this->assertSame(5, $event->fresh()->capacity);
    }

    // ---------- Delete ----------

    public function test_delete_requires_a_confirmation_page_first(): void
    {
        $event = $this->ownEvent()->create(['title' => 'Film Night']);

        $this->actingAs($this->owner)->get(route('organizer.events.delete', $event))
            ->assertOk()->assertSee('Delete this event?')->assertSee('Film Night');
        $this->assertDatabaseHas('events', ['id' => $event->id]);
    }

    public function test_destroy_deletes_event_and_cascades_registrations(): void
    {
        $event = $this->ownEvent()->create();
        Registration::factory()->count(2)->for($event)->create();

        $this->actingAs($this->owner)->delete(route('organizer.events.destroy', $event))
            ->assertRedirect(route('organizer.events.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('events', ['id' => $event->id]);
        $this->assertDatabaseCount('registrations', 0); // no orphans
    }

    public function test_unknown_event_returns_404_for_organizer_pages(): void
    {
        $this->actingAs($this->owner)->get('/organizer/events/999999')->assertNotFound();
        $this->actingAs($this->owner)->get('/organizer/events/999999/edit')->assertNotFound();
    }

    // ---------- Registrations and integrity ----------

    public function test_successful_registration_is_saved_and_takes_a_seat(): void
    {
        $event = Event::factory()->withCapacity(3)->create();

        $this->actingAs($this->sam)->post(route('registrations.store'), $this->registrationFor($event))
            ->assertRedirect(route('registrations.confirmation'));

        $this->assertDatabaseHas('registrations', ['event_id' => $event->id, 'email' => 'sam.lee@example.test']);
        $this->assertSame(2, $event->fresh()->remaining_capacity);
    }

    public function test_duplicate_registration_is_rejected(): void
    {
        $event = Event::factory()->withCapacity(3)->create();
        $this->actingAs($this->sam)->post(route('registrations.store'), $this->registrationFor($event));

        $this->actingAs($this->sam)->from(route('home'))
            ->post(route('registrations.store'), $this->registrationFor($event))
            ->assertRedirect(route('home'))
            ->assertSessionHasErrors(['event_id' => 'You are already registered for this event.']);

        $this->assertDatabaseCount('registrations', 1);
        $this->assertSame(2, $event->fresh()->remaining_capacity);
    }

    public function test_service_rejects_duplicate_even_without_form_validation(): void
    {
        $event = Event::factory()->withCapacity(3)->create();
        $service = app(RegistrationService::class);
        $data = ['attendance_mode' => 'online'];
        $service->register($event->id, $this->sam, $data);

        $this->expectException(RegistrationRejected::class);
        $service->register($event->id, $this->sam, $data);
    }

    public function test_full_event_is_rejected(): void
    {
        $event = Event::factory()->withCapacity(1)->create();
        $this->actingAs($this->sam)->post(route('registrations.store'), $this->registrationFor($event));

        $this->actingAs($this->student(['email' => 'late@example.test']))->from(route('home'))
            ->post(route('registrations.store'), $this->registrationFor($event))
            ->assertRedirect(route('home'))
            ->assertSessionHasErrors(['event_id' => 'Sorry, this event is full.']);

        $this->assertDatabaseCount('registrations', 1);
        $this->assertSame(0, $event->fresh()->remaining_capacity);
    }

    public function test_draft_or_cancelled_event_cannot_be_registered(): void
    {
        $draft = Event::factory()->draft()->create();
        $cancelled = Event::factory()->cancelled()->create();

        $this->actingAs($this->sam)->post(route('registrations.store'), $this->registrationFor($draft))->assertSessionHasErrors('event_id');
        $this->actingAs($this->sam)->post(route('registrations.store'), $this->registrationFor($cancelled))->assertSessionHasErrors('event_id');
        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_transaction_rolls_back_when_second_operation_fails(): void
    {
        $event = Event::factory()->withCapacity(5)->create();

        // Force operation 2 (taking a seat) to fail AFTER operation 1 (insert) ran.
        Event::updating(function () {
            throw new RuntimeException('Simulated failure while taking a seat');
        });

        try {
            $rollback = $this->student(['email' => 'rollback@example.test']);
            app(RegistrationService::class)->register($event->id, $rollback, ['attendance_mode' => 'online']);
            $this->fail('The simulated failure should have been thrown.');
        } catch (RuntimeException $e) {
            $this->assertSame('Simulated failure while taking a seat', $e->getMessage());
        } finally {
            Event::flushEventListeners();
        }

        // The registration insert was rolled back, and the seat count is unchanged.
        $this->assertDatabaseMissing('registrations', ['email' => 'rollback@example.test']);
        $this->assertSame(5, $event->fresh()->remaining_capacity);
    }

    public function test_database_unique_key_blocks_duplicate_rows(): void
    {
        $event = Event::factory()->create();
        Registration::factory()->for($event)->create(['email' => 'same@example.test']);

        $this->expectException(UniqueConstraintViolationException::class);
        Registration::factory()->for($event)->create(['email' => 'same@example.test']);
    }

    public function test_seeder_creates_12_events_without_exceeding_capacity(): void
    {
        $this->seed();

        $this->assertSame(12, Event::count());
        $this->assertSame(0, Event::whereNull('organizer_id')->count());
        $this->assertSame(0, Registration::whereNull('user_id')->count());
        $this->assertGreaterThanOrEqual(4, Event::distinct()->count('status'));
        foreach (Event::withCount('registrations')->get() as $event) {
            $this->assertLessThanOrEqual($event->capacity, $event->registrations_count);
            $this->assertSame($event->capacity - $event->registrations_count, $event->remaining_capacity);
        }
    }
}
