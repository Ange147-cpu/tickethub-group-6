<?php

namespace App\Data;

use App\Enums\EventCategory;
use Carbon\CarbonInterface;

/**
 * Critères de recherche du catalogue, déjà validés par ListEventsRequest.
 * L'action reçoit cet objet : elle ne connaît ni la Request ni HTTP.
 */
final readonly class EventFilters
{
    public function __construct(
        public ?string $city = null,
        public ?EventCategory $category = null,
        public ?CarbonInterface $startsAfter = null,
        public ?CarbonInterface $startsBefore = null,
        public ?int $priceMax = null,
        public bool $availableOnly = false,
        public ?string $search = null,
        public string $sort = 'starts_at',
        public int $perPage = 15,
    ) {}
}
