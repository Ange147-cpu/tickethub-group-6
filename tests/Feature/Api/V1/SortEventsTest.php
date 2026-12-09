<?php

use App\Models\Event;
use App\Models\TicketCategory;

use function Pest\Laravel\getJson;

/**
 * Trois événements dont l'ordre diffère selon le critère :
 *  - date  : a (J+1), b (J+2), c (J+3)
 *  - titre : b (Alpha), c (Bravo), a (Charlie)
 *  - prix  : b (2 000), a (5 000), c (9 000)
 *
 * @return array<string, Event>
 */
function evenementsATrier(): array
{
    $events = [
        'a' => Event::factory()->published()->create(['title' => 'Charlie', 'starts_at' => now()->addDays(1)]),
        'b' => Event::factory()->published()->create(['title' => 'Alpha', 'starts_at' => now()->addDays(2)]),
        'c' => Event::factory()->published()->create(['title' => 'Bravo', 'starts_at' => now()->addDays(3)]),
    ];

    TicketCategory::factory()->for($events['a'])->create(['price' => 5000]);
    TicketCategory::factory()->for($events['a'])->create(['price' => 8000]);
    TicketCategory::factory()->for($events['b'])->create(['price' => 2000]);
    TicketCategory::factory()->for($events['c'])->create(['price' => 9000]);

    return $events;
}

it('trie les résultats selon chaque tri autorisé', function (string $sort, array $ordre) {
    $events = evenementsATrier();

    $ids = getJson("/api/v1/events?sort={$sort}")->assertOk()->json('data.*.id');

    expect($ids)->toBe(array_map(fn (string $cle) => $events[$cle]->id, $ordre));
})->with([
    'date croissante' => ['starts_at', ['a', 'b', 'c']],
    'date décroissante' => ['-starts_at', ['c', 'b', 'a']],
    'titre croissant' => ['title', ['b', 'c', 'a']],
    'titre décroissant' => ['-title', ['a', 'c', 'b']],
    'prix croissant' => ['price', ['b', 'a', 'c']],
    'prix décroissant' => ['-price', ['c', 'a', 'b']],
]);

it('trie par date de début par défaut', function () {
    $events = evenementsATrier();

    expect(getJson('/api/v1/events')->json('data.*.id'))
        ->toBe([$events['a']->id, $events['b']->id, $events['c']->id]);
});

it('expose le prix minimum des catégories dans price_from', function () {
    $events = evenementsATrier();

    $response = getJson('/api/v1/events?sort=price')->assertOk();

    expect((float) $response->json('data.0.price_from'))->toBe(2000.0)
        ->and((float) $response->json('data.1.price_from'))->toBe(5000.0);
});

it('garde un ordre stable entre deux événements de même date', function () {
    $date = now()->addDays(5)->startOfHour();
    $premier = Event::factory()->published()->create(['starts_at' => $date]);
    $second = Event::factory()->published()->create(['starts_at' => $date]);

    expect(getJson('/api/v1/events')->json('data.*.id'))->toBe([$premier->id, $second->id])
        ->and(getJson('/api/v1/events?sort=-starts_at')->json('data.*.id'))->toBe([$premier->id, $second->id]);
});

it('refuse un tri hors liste blanche avec une 422', function (string $sort) {
    getJson('/api/v1/events?sort='.urlencode($sort))
        ->assertUnprocessable()
        ->assertJsonPath('status', 422)
        ->assertJsonValidationErrors('sort');
})->with([
    'colonne sensible' => ['password'],
    'injection SQL' => ['id;DROP TABLE users'],
    'colonne non exposée' => ['organizer_id'],
]);
