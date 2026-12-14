<?php

use App\Models\Event;
use App\Models\Ticket;
use App\Models\TicketCategory;
use Illuminate\Support\Facades\DB;

use function Pest\Laravel\getJson;

/** Crée une catégorie de billets et émet $vendus billets dessus. */
function categorie(Event $event, int $prix, int $quota, int $vendus = 0): TicketCategory
{
    $categorie = TicketCategory::factory()->for($event)->create(['price' => $prix, 'quota' => $quota]);

    if ($vendus > 0) {
        Ticket::factory()->count($vendus)->for($categorie)->create();
    }

    return $categorie;
}

it('filtre par budget maximum', function () {
    $abordable = Event::factory()->published()->upcoming()->create();
    categorie($abordable, prix: 5000, quota: 100);
    categorie($abordable, prix: 50000, quota: 100);

    $cher = Event::factory()->published()->upcoming()->create();
    categorie($cher, prix: 25000, quota: 100);

    getJson('/api/v1/events?filter[price_max]=10000')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $abordable->id);
});

it('filtre les événements qui ont encore des places', function () {
    $disponible = Event::factory()->published()->upcoming()->create();
    categorie($disponible, prix: 5000, quota: 3, vendus: 1);

    $complet = Event::factory()->published()->upcoming()->create();
    categorie($complet, prix: 5000, quota: 2, vendus: 2);

    getJson('/api/v1/events?filter[available]=1')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $disponible->id);
});

it('applique budget et disponibilité à la même catégorie', function () {
    // VIP disponible mais trop chère + Standard pas chère mais complète : ne suffit pas.
    $piege = Event::factory()->published()->upcoming()->create();
    categorie($piege, prix: 50000, quota: 10, vendus: 0);
    categorie($piege, prix: 5000, quota: 1, vendus: 1);

    // Une catégorie à la fois abordable et disponible : convient.
    $attendu = Event::factory()->published()->upcoming()->create();
    categorie($attendu, prix: 5000, quota: 10, vendus: 2);

    getJson('/api/v1/events?filter[price_max]=10000&filter[available]=1')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $attendu->id);
});

it('garde un nombre de requêtes constant avec ces filtres', function () {
    $creer = function (int $nombre) {
        Event::factory()->published()->upcoming()->count($nombre)->create()
            ->each(fn (Event $event) => categorie($event, prix: 5000, quota: 10, vendus: 1));
    };

    $creer(2);
    DB::enableQueryLog();
    getJson('/api/v1/events?filter[price_max]=10000&filter[available]=1')->assertOk()->assertJsonCount(2, 'data');
    $avec2 = count(DB::getQueryLog());

    $creer(8);
    DB::flushQueryLog();
    getJson('/api/v1/events?filter[price_max]=10000&filter[available]=1')->assertOk()->assertJsonCount(10, 'data');
    $avec10 = count(DB::getQueryLog());

    expect($avec10)->toBe($avec2);
});

it('refuse un budget ou une disponibilité invalide avec une 422', function (string $query, string $champ) {
    getJson("/api/v1/events?{$query}")
        ->assertUnprocessable()
        ->assertJsonValidationErrors($champ);
})->with([
    'budget négatif' => ['filter[price_max]=-1', 'filter.price_max'],
    'budget non numérique' => ['filter[price_max]=gratuit', 'filter.price_max'],
    'disponibilité non booléenne' => ['filter[available]=peut-etre', 'filter.available'],
]);
