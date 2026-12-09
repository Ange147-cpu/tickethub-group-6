<?php

namespace App\Actions;

use App\Data\EventFilters;
use App\Models\Event;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListPublishedEvents
{
    /**
     * Événements publiés et à venir, filtrés selon les critères reçus.
     *
     * @return LengthAwarePaginator<int, Event>
     */
    public function handle(EventFilters $filters): LengthAwarePaginator
    {
        return Event::query()
            ->published()
            ->upcoming()
            ->when($filters->city, fn ($query, $city) => $query->inCity($city))
            ->when($filters->category, fn ($query, $category) => $query->inCategory($category))
            ->when($filters->startsAfter, fn ($query, $date) => $query->startsAfter($date))
            ->when($filters->startsBefore, fn ($query, $date) => $query->startsBefore($date))
            ->with('venue')
            ->orderBy('starts_at')
            ->orderBy('id')
            ->paginate($filters->perPage)
            ->withQueryString();
    }
}
