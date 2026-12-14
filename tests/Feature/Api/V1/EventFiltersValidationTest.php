<?php

use App\Enums\EventCategory;
use App\Models\Event;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\Venue;

use function Pest\Laravel\getJson;

/*
| BIL-206 — Verrouiller le contrat de GET /api/v1/events.
| Si un paramètre change de comportement, ces tests échouent.
*/

it('refuse les paramètres invalides avec une 422 au format du contrat', function (string $query, string $champ) {
    getJson("/api/v1/events?{$query}")
        ->assertUnprocessable()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('status', 422)
        ->assertJsonValidationErrors($champ);
})->with([
    'tri interdit' => ['sort=password', 'sort'],
    'tri avec injection SQL' => ['sort='.urlencode('id;DROP TABLE users'), 'sort'],
    'filtre inconnu' => ['filter[organizer_id]=1', 'filter'],
    'catégorie inconnue' => ['filter[category]=cinema', 'filter.category'],
    'date invalide' => ['filter[starts_after]=demain', 'filter.starts_after'],
    'plage de dates inversée' => ['filter[starts_after]=2027-02-01&filter[starts_before]=2027-01-01', 'filter.starts_before'],
    'budget négatif' => ['filter[price_max]=-5', 'filter.price_max'],
    'disponibilité non booléenne' => ['filter[available]=oui', 'filter.available'],
    'recherche trop courte' => ['q=ab', 'q'],
    'recherche trop longue' => ['q='.str_repeat('a', 101), 'q'],
    'taille de page nulle' => ['per_page=0', 'per_page'],
    'taille de page trop grande' => ['per_page=101', 'per_page'],
]);

it('accepte chaque paramètre valide', function (string $query) {
    getJson("/api/v1/events?{$query}")->assertOk();
})->with([
    'ville' => ['filter[city]=Abidjan'],
    'catégorie' => ['filter[category]=concert'],
    'dates' => ['filter[starts_after]=2027-01-01&filter[starts_before]=2027-12-31'],
    'budget' => ['filter[price_max]=10000'],
    'disponibilité' => ['filter[available]=1'],
    'tri' => ['sort=-price'],
    'taille de page' => ['per_page=100'],
]);

it('combine ville, catégorie, budget, disponibilité et tri', function () {
    $abidjan = Venue::factory()->create(['city' => 'Abidjan']);
    $dakar = Venue::factory()->create(['city' => 'Dakar']);

    $creer = function (Venue $lieu, EventCategory $categorie, int $prix, int $quota, int $vendus, int $jours) {
        $event = Event::factory()->published()->for($lieu)
            ->create(['category' => $categorie, 'starts_at' => now()->addDays($jours)]);
        $billets = TicketCategory::factory()->for($event)->create(['price' => $prix, 'quota' => $quota]);
        Ticket::factory()->count($vendus)->for($billets)->create();

        return $event;
    };

    $tard = $creer($abidjan, EventCategory::Concert, 5000, 10, 0, 20);
    $tot = $creer($abidjan, EventCategory::Concert, 8000, 10, 2, 5);
    $creer($dakar, EventCategory::Concert, 5000, 10, 0, 5);      // mauvaise ville
    $creer($abidjan, EventCategory::Sport, 5000, 10, 0, 5);      // mauvaise catégorie
    $creer($abidjan, EventCategory::Concert, 30000, 10, 0, 5);   // trop cher
    $creer($abidjan, EventCategory::Concert, 5000, 2, 2, 5);     // complet

    $ids = getJson('/api/v1/events?filter[city]=Abidjan&filter[category]=concert'
        .'&filter[price_max]=10000&filter[available]=1&sort=-starts_at')
        ->assertOk()
        ->json('data.*.id');

    expect($ids)->toBe([$tard->id, $tot->id]);
});
