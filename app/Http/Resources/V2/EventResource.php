<?php

namespace App\Http\Resources\V2;

use App\Http\Resources\V1\VenueResource;
use App\Models\Event;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * BIL-304 — Événement en v2 : price_from devient { amount, currency }.
 * Le lieu ne change pas entre v1 et v2 : on réutilise la Resource v1.
 *
 * @mixin Event
 */
class EventResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'category' => $this->category,
            'starts_at' => $this->starts_at->toIso8601String(),
            'price_from' => $this->whenHas(
                'ticket_categories_min_price',
                fn ($price) => $price === null ? null : Money::of($price),
            ),
            'venue' => VenueResource::make($this->whenLoaded('venue')),
            'ticket_categories' => TicketCategoryResource::collection($this->whenLoaded('ticketCategories')),
        ];
    }
}
