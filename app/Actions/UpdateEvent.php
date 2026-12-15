<?php

namespace App\Actions;

use App\Models\Event;

/**
 * BIL-302 — Modifie un événement (le statut ne change jamais ici : voir PublishEvent).
 */
class UpdateEvent
{
    /**
     * @param  array<string, mixed>  $data  données validées par UpdateEventRequest
     */
    public function handle(Event $event, array $data): Event
    {
        $event->update($data);

        return $event;
    }
}
