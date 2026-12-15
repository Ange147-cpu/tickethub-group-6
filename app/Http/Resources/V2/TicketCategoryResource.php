<?php

namespace App\Http\Resources\V2;

use App\Models\TicketCategory;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * BIL-304 — Catégorie de billets en v2 : le prix devient { amount, currency }.
 *
 * @mixin TicketCategory
 */
class TicketCategoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'price' => Money::of($this->price, $this->currency),
            'remaining' => $this->whenCounted(
                'tickets',
                fn () => max(0, $this->quota - $this->tickets_count),
            ),
        ];
    }
}
