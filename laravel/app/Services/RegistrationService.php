<?php

namespace App\Services;

use App\Exceptions\RegistrationRejected;
use App\Models\Event;
use App\Models\Registration;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class RegistrationService
{
    /**
     * Create a registration and take one seat, as ONE database transaction.
     * If any step fails, both the new registration and the seat change are
     * rolled back, so the data can never disagree.
     *
     * @param  array{name: string, email: string, attendance_mode: string, accessibility_needs?: string|null}  $data
     */
    public function register(int $eventId, array $data): Registration
    {
        try {
            return DB::transaction(function () use ($eventId, $data) {
                // Lock the event row so two people cannot take the last seat at once.
                $event = Event::query()->whereKey($eventId)->lockForUpdate()->first();

                if ($event === null || $event->status !== 'published') {
                    throw new RegistrationRejected('This event is not open for registration.');
                }

                if ($event->registrations()->where('email', $data['email'])->exists()) {
                    throw new RegistrationRejected('This email is already registered for this event.');
                }

                if ($event->remaining_capacity < 1) {
                    throw new RegistrationRejected('Sorry, this event is full.');
                }

                // Operation 1: save the registration.
                $registration = $event->registrations()->create($data);

                // Operation 2: take one seat.
                $event->decrement('remaining_capacity');

                return $registration;
            });
        } catch (UniqueConstraintViolationException) {
            // The database unique (event_id, email) key caught a duplicate.
            throw new RegistrationRejected('This email is already registered for this event.');
        }
    }
}
