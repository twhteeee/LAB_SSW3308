<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class EventPolicy
{
    // ?User: guests may call this, so published events are public
    public function view(?User $user, Event $event): Response|bool
    {
        if ($event->status === 'published') {
            return true;
        }

        return ($user && $this->owns($user, $event)) ? true : Response::denyAsNotFound();   // 404: hide drafts
    }

    public function create(User $user): bool
    {
        return $user->isOrganizer();
    }

    public function update(User $user, Event $event): bool
    {
        return $user->isOrganizer() && $this->owns($user, $event);
    }

    public function delete(User $user, Event $event): bool
    {
        return $this->update($user, $event);
    }

    public function viewRegistrations(User $user, Event $event): bool
    {
        return $this->update($user, $event);
    }

    public function register(User $user, Event $event): Response|bool
    {
        if (! $user->isStudent()) {
            return false;                                   // organizers do not register themselves
        }

        return $event->status === 'published' ? true : Response::denyAsNotFound();
    }

    private function owns(User $user, Event $event): bool
    {
        return $event->user_id !== null && $event->user_id === $user->id;
    }
}
