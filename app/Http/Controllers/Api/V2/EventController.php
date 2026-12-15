<?php

namespace App\Http\Controllers\Api\V2;

use App\Actions\ListPublishedEvents;
use App\Actions\ShowPublishedEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ListEventsRequest;
use App\Http\Resources\V2\EventResource;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * BIL-304 — Catalogue v2. Même Form Request et mêmes Actions que la v1 :
 * seule la présentation (Resources V2) change.
 */
class EventController extends Controller
{
    /**
     * Lister les événements (v2).
     *
     * Mêmes filtres, tri, recherche et pagination que la v1.
     * Différence : price_from est un objet { amount, currency }, amount en plus petite unité de la devise.
     */
    public function index(ListEventsRequest $request, ListPublishedEvents $action): AnonymousResourceCollection
    {
        return EventResource::collection($action->handle($request->toFilters()));
    }

    /**
     * Consulter un événement (v2).
     *
     * Les prix des catégories de billets sont des objets { amount, currency }.
     * Un événement en brouillon ou inexistant renvoie une 404.
     *
     * @throws ModelNotFoundException
     */
    public function show(int $event, ShowPublishedEvent $action): EventResource
    {
        return EventResource::make($action->handle($event));
    }
}
