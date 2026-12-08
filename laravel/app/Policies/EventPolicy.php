<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Deny by default: every method returns true only for the exact role/owner.
 * Laravel finds this policy automatically for App\Models\Event.
 */
class EventPolicy
{
    /** Anyone (also guests) may see the list of published events. */
    public function viewAny(?User $user): bool
    {
        return true;
    }

    /**
     * Published events are public; drafts etc. only for their owner.
     * Everyone else gets 404, so the API does not reveal that a draft exists.
     */
    public function view(?User $user, Event $event): Response
    {
        return $event->status === 'published' || $event->isOwnedBy($user)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    /** Organizer dashboard (list of MY events). */
    public function manage(User $user): bool
    {
        return $user->isOrganizer();
    }

    public function create(User $user): bool
    {
        return $user->isOrganizer();
    }

    public function update(User $user, Event $event): bool
    {
        return $user->isOrganizer() && $event->isOwnedBy($user);
    }

    public function delete(User $user, Event $event): bool
    {
        return $user->isOrganizer() && $event->isOwnedBy($user);
    }

    /** Attendee list of one event: only the owning organizer. */
    public function viewRegistrations(User $user, Event $event): bool
    {
        return $user->isOrganizer() && $event->isOwnedBy($user);
    }
}
