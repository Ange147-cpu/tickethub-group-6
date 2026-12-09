<?php

namespace App\Actions;

use App\Enums\EventStatus;
use App\Models\Event;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListPublishedEvents
{
    /**
     * Événements publiés et à venir, triés par date de début croissante.
     *
     * @return LengthAwarePaginator<int, Event>
     */
    public function handle(int $perPage = 15): LengthAwarePaginator
    {
        return Event::query()
            ->with('venue')
            ->where('status', EventStatus::Published)
            ->where('starts_at', '>', now())
            ->orderBy('starts_at')
            ->paginate($perPage)
            ->withQueryString();
    }
}
