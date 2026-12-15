<?php

namespace App\Actions;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\User;

/**
 * BIL-302 — Crée un événement en brouillon, avec l'utilisateur comme organisateur.
 */
class CreateEvent
{
    /**
     * @param  array<string, mixed>  $data  données validées par StoreEventRequest
     */
    public function handle(User $organizer, array $data): Event
    {
        return Event::create([
            ...$data,
            'organizer_id' => $organizer->id,
            'status' => EventStatus::Draft,
        ]);
    }
}
