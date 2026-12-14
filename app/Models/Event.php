<?php

namespace App\Models;

use App\Enums\EventCategory;
use App\Enums\EventStatus;
use Carbon\CarbonInterface;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $starts_at
 * @property Carbon|null $ends_at
 */
#[Fillable(['organizer_id', 'venue_id', 'title', 'description', 'category', 'status', 'starts_at', 'ends_at'])]
class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => EventCategory::class,
            'status' => EventStatus::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function organizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organizer_id');
    }

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    public function ticketCategories(): HasMany
    {
        return $this->hasMany(TicketCategory::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function tickets(): HasManyThrough
    {
        return $this->hasManyThrough(Ticket::class, TicketCategory::class);
    }

    // ---- Scopes : critères de recherche réutilisables ----

    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('status', EventStatus::Published);
    }

    #[Scope]
    protected function upcoming(Builder $query): void
    {
        $query->where('starts_at', '>', now());
    }

    #[Scope]
    protected function inCity(Builder $query, string $city): void
    {
        $query->whereHas('venue', fn (Builder $venue) => $venue->where('city', $city));
    }

    #[Scope]
    protected function inCategory(Builder $query, EventCategory $category): void
    {
        $query->where('category', $category);
    }

    #[Scope]
    protected function startsAfter(Builder $query, CarbonInterface $date): void
    {
        $query->where('starts_at', '>=', $date);
    }

    #[Scope]
    protected function startsBefore(Builder $query, CarbonInterface $date): void
    {
        $query->where('starts_at', '<=', $date);
    }

    /** Recherche plein texte sur le titre et la description (index FULLTEXT). */
    #[Scope]
    protected function search(Builder $query, string $terms): void
    {
        $query->whereFullText(['title', 'description'], $terms);
    }

    /**
     * Garde les événements dont AU MOINS UNE MÊME catégorie de billets respecte
     * tous les critères demandés (prix maximum et/ou places restantes).
     * Les deux conditions sont dans le même whereHas : elles portent sur la même catégorie.
     */
    #[Scope]
    protected function withMatchingTicketCategory(Builder $query, ?int $priceMax, bool $availableOnly): void
    {
        $query->whereHas('ticketCategories', function (Builder $category) use ($priceMax, $availableOnly) {
            if ($priceMax !== null) {
                $category->where('price', '<=', $priceMax);
            }

            if ($availableOnly) {
                $category->whereRaw(
                    'quota > (select count(*) from tickets where tickets.ticket_category_id = ticket_categories.id)'
                );
            }
        });
    }
}
