<?php

namespace App\Actions;

use App\Enums\EventStatus;
use App\Models\Event;

class ShowPublishedEvent
{
    /**
     * Détail d'un événement publié, avec son lieu et ses catégories de billets.
     * Le nombre de billets émis est calculé par la base (withCount), sans charger les billets.
     */
    public function handle(int $eventId): Event
    {
        return Event::query()
            ->where('status', EventStatus::Published)
            ->with([
                'venue',
                'ticketCategories' => fn ($query) => $query->withCount('tickets'),
            ])
            ->findOrFail($eventId);
    }
}
