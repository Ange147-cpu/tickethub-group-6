<?php

namespace App\Actions;

use App\Enums\EventStatus;
use App\Models\Event;
use Illuminate\Validation\ValidationException;

/**
 * BIL-302 — Publie un événement s'il est prêt à être vendu.
 */
class PublishEvent
{
    /**
     * @throws ValidationException si l'événement n'a pas de catégorie de billets ou si sa date est passée
     */
    public function handle(Event $event): Event
    {
        $errors = [];

        if (! $event->ticketCategories()->exists()) {
            $errors['ticket_categories'] = ['Ajoutez au moins une catégorie de billets avant de publier l\'événement.'];
        }

        if (! $event->starts_at->isFuture()) {
            $errors['starts_at'] = ['La date de début doit être dans le futur pour publier l\'événement.'];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $event->update(['status' => EventStatus::Published]);

        return $event;
    }
}
