<?php

namespace App\Policies;

use App\Models\Registration;
use App\Models\User;

class RegistrationPolicy
{
    /** Students register themselves; organizers cannot register. */
    public function create(User $user): bool
    {
        return $user->isStudent();
    }

    /** "My registrations" list. */
    public function viewOwn(User $user): bool
    {
        return $user->isStudent();
    }

    /** The student who owns it, or the organizer who owns the event. */
    public function view(User $user, Registration $registration): bool
    {
        if ($registration->user_id !== null && $registration->user_id === $user->id) {
            return true;
        }

        return $user->isOrganizer() && $registration->event?->isOwnedBy($user) === true;
    }

    /** Only the student who made it may cancel it. */
    public function delete(User $user, Registration $registration): bool
    {
        return $user->isStudent() && $registration->user_id === $user->id;
    }
}
