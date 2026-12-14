<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\ListPublishedEvents;
use App\Actions\ShowPublishedEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ListEventsRequest;
use App\Http\Resources\V1\EventResource;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class EventController extends Controller
{
    /**
     * Lister les événements.
     *
     * Renvoie les événements publiés et à venir, paginés.
     * Filtres combinables : filter[city], filter[category], filter[starts_after], filter[starts_before],
     * filter[price_max], filter[available]. Recherche plein texte : q (3 caractères minimum).
     * Tri : sort (starts_at, title, price ; préfixe « - » pour l'ordre inverse).
     * Tout paramètre inconnu ou toute valeur hors liste est refusé avec une 422.
     */
    public function index(ListEventsRequest $request, ListPublishedEvents $action): AnonymousResourceCollection
    {
        return EventResource::collection($action->handle($request->toFilters()));
    }

    /**
     * Consulter un événement.
     *
     * Renvoie un événement publié avec son lieu et ses catégories de billets (places restantes comprises).
     * Un événement en brouillon ou inexistant renvoie une 404.
     *
     * @throws ModelNotFoundException
     */
    public function show(int $event, ShowPublishedEvent $action): EventResource
    {
        return EventResource::make($action->handle($event));
    }
}
