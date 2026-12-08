<?php

namespace App\Services;

use App\Exceptions\RegistrationRejected;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * The ONLY place that knows the registration rules (Lab 7 Task 1):
 * open event, one registration per student, capacity, needs only for
 * in-person attendance, and the transaction that keeps seats correct.
 * Controllers (Blade form and API) only pass HTTP input in and turn the
 * result or RegistrationRejected into a response.
 */
class RegistrationService
{
    /**
     * Register the logged-in student for an event, as ONE database transaction.
     * Name and email always come from the student's own account.
     *
     * @param  array{attendance_mode: string, accessibility_needs?: string|null}  $data
     */
    public function register(int $eventId, User $student, array $data): Registration
    {
        try {
            $registration = DB::transaction(function () use ($eventId, $student, $data) {
                // Lock the event row so two people cannot take the last seat at once.
                $event = Event::query()->whereKey($eventId)->lockForUpdate()->first();

                if ($event === null || $event->status !== 'published') {
                    throw new RegistrationRejected('This event is not open for registration.');
                }

                $already = $event->registrations()
                    ->where(fn ($q) => $q->where('user_id', $student->id)->orWhere('email', strtolower($student->email)))
                    ->exists();
                if ($already) {
                    throw new RegistrationRejected('You are already registered for this event.');
                }

                if ($event->remaining_capacity < 1) {
                    throw new RegistrationRejected('Sorry, this event is full.');
                }

                // Operation 1: save the registration.
                $registration = new Registration([
                    'name' => $student->name,
                    'email' => strtolower($student->email),
                    'attendance_mode' => $data['attendance_mode'],
                    // Needs only make sense for people attending in person.
                    'accessibility_needs' => $data['attendance_mode'] === 'in_person'
                        ? ($data['accessibility_needs'] ?? null)
                        : null,
                ]);
                $registration->event()->associate($event);
                $registration->user()->associate($student);
                $registration->save();

                // Operation 2: take one seat.
                $event->decrement('remaining_capacity');

                return $registration;
            });
        } catch (UniqueConstraintViolationException) {
            // The database unique keys caught a duplicate that slipped past the check.
            throw new RegistrationRejected('You are already registered for this event.');
        }

        Log::info('registration.created', [
            'user_id' => $student->id,
            'event_id' => $registration->event_id,
            'registration_id' => $registration->id,
        ]);

        return $registration;
    }

    /**
     * Cancel a registration and give the seat back, in one transaction.
     */
    public function cancel(Registration $registration, User $actor): void
    {
        DB::transaction(function () use ($registration) {
            $event = Event::query()->whereKey($registration->event_id)->lockForUpdate()->first();
            $registration->delete();
            if ($event !== null && $event->remaining_capacity < $event->capacity) {
                $event->increment('remaining_capacity');
            }
        });

        Log::info('registration.cancelled', [
            'user_id' => $actor->id,
            'event_id' => $registration->event_id,
            'registration_id' => $registration->id,
        ]);
    }
}
