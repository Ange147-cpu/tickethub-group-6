<?php

namespace App\Actions;

use App\Data\EventFilters;
use App\Models\Event;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class ListPublishedEvents
{
    /**
     * Événements publiés et à venir, filtrés et triés selon les critères reçus.
     *
     * @return LengthAwarePaginator<int, Event>
     */
    public function handle(EventFilters $filters): LengthAwarePaginator
    {
        $query = Event::query()
            ->published()
            ->upcoming()
            ->when($filters->city, fn ($query, $city) => $query->inCity($city))
            ->when($filters->category, fn ($query, $category) => $query->inCategory($category))
            ->when($filters->startsAfter, fn ($query, $date) => $query->startsAfter($date))
            ->when($filters->startsBefore, fn ($query, $date) => $query->startsBefore($date))
            ->when(
                $filters->priceMax !== null || $filters->availableOnly,
                fn ($query) => $query->withMatchingTicketCategory($filters->priceMax, $filters->availableOnly),
            )
            ->when($filters->search, fn ($query, $terms) => $query->search($terms))
            ->with('venue')
            ->withMin('ticketCategories', 'price');

        $this->applySort($query, $filters->sort);

        return $query->paginate($filters->perPage)->withQueryString();
    }

    /**
     * Le tri a déjà été validé par la liste blanche : seules des colonnes connues arrivent ici.
     * Le tri secondaire sur id garantit un ordre stable entre deux événements à égalité.
     *
     * @param  Builder<Event>  $query
     */
    private function applySort(Builder $query, string $sort): void
    {
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';

        $column = match (ltrim($sort, '-')) {
            'title' => 'title',
            'price' => 'ticket_categories_min_price',
            default => 'starts_at',
        };

        $query->orderBy($column, $direction)->orderBy('id');
    }
}
