<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Event;
use App\Models\User;

/**
 * BIL-302 — Qui peut gérer un événement.
 */
class EventPolicy
{
    /** L'admin peut tout ; pour les autres, on applique les règles ci-dessous. */
    public function before(User $user): ?bool
    {
        return $user->hasRole(UserRole::Admin) ? true : null;
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Organizer);
    }

    /** Seul l'organisateur de l'événement peut le modifier. */
    public function update(User $user, Event $event): bool
    {
        return $event->organizer()->is($user);
    }

    /** Seul l'organisateur de l'événement peut le publier. */
    public function publish(User $user, Event $event): bool
    {
        return $event->organizer()->is($user);
    }
}
