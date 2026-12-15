<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\CreateEvent;
use App\Actions\PublishEvent;
use App\Actions\UpdateEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreEventRequest;
use App\Http\Requests\Api\V1\UpdateEventRequest;
use App\Http\Resources\V1\OrganizerEventResource;
use App\Models\Event;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

/**
 * BIL-302 — Gestion de ses événements par un organisateur (jeton avec events:write).
 */
class OrganizerEventController extends Controller
{
    /**
     * Créer un événement (en brouillon).
     */
    public function store(StoreEventRequest $request, CreateEvent $action): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return OrganizerEventResource::make($action->handle($user, $request->validated()))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Modifier un événement.
     */
    public function update(UpdateEventRequest $request, Event $event, UpdateEvent $action): OrganizerEventResource
    {
        return OrganizerEventResource::make($action->handle($event, $request->validated()));
    }

    /**
     * Publier un événement.
     *
     * Exige au moins une catégorie de billets et une date de début future.
     */
    public function publish(Event $event, PublishEvent $action): OrganizerEventResource
    {
        Gate::authorize('publish', $event); // 403 si la Policy refuse

        return OrganizerEventResource::make($action->handle($event));
    }
}
