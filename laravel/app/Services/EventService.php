<?php

namespace App\Services;

use App\Models\Event;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Event rules shared by the Blade organizer pages and the JSON API:
 * the owner is the logged-in organizer, free seats follow the capacity,
 * and capacity can never drop below the people already registered.
 */
class EventService
{
    /**
     * @param  array<string, mixed>  $data  validated StoreEventRequest data
     */
    public function create(User $organizer, array $data): Event
    {
        $event = new Event($data);
        $event->remaining_capacity = $event->capacity;
        $event->organizer()->associate($organizer);
        $event->save();

        Log::info('event.created', ['user_id' => $organizer->id, 'event_id' => $event->id]);

        return $event;
    }

    /**
     * @param  array<string, mixed>  $data  validated input (may be partial for PATCH)
     *
     * @throws ValidationException when capacity is below the registrations
     */
    public function update(Event $event, User $actor, array $data): Event
    {
        $event = DB::transaction(function () use ($event, $data) {
            $locked = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();
            $taken = $locked->registrations()->count();
            $locked->fill($data);

            if ($locked->capacity < $taken) {
                throw ValidationException::withMessages([
                    'capacity' => 'Capacity cannot be lower than the '.$taken.' people already registered.',
                ]);
            }

            // Free seats always follow the new capacity.
            $locked->remaining_capacity = $locked->capacity - $taken;
            $locked->save();

            return $locked;
        });

        Log::info('event.updated', ['user_id' => $actor->id, 'event_id' => $event->id]);

        return $event;
    }

    public function delete(Event $event, User $actor): void
    {
        $id = $event->id;
        $event->delete(); // registrations are removed by the ON DELETE CASCADE rule

        Log::info('event.deleted', ['user_id' => $actor->id, 'event_id' => $id]);
    }
}
