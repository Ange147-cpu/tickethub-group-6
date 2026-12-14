<?php

use App\Models\Event;
use App\Models\Venue;

use function Pest\Laravel\getJson;

/*
| Suite Integration : DatabaseTruncation au lieu de RefreshDatabase.
| InnoDB ne met à jour l'index FULLTEXT qu'au commit : dans une transaction
| annulée (RefreshDatabase), whereFullText ne verrait pas les données du test.
*/

it('recherche par mot-clé dans le titre', function () {
    $jazz = Event::factory()->published()->upcoming()
        ->create(['title' => 'Nuit du jazz', 'description' => 'Une soirée musicale.']);
    Event::factory()->published()->upcoming()
        ->create(['title' => 'Match de football', 'description' => 'Une rencontre sportive.']);

    getJson('/api/v1/events?q=jazz')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $jazz->id);
});

it('recherche aussi dans la description', function () {
    $event = Event::factory()->published()->upcoming()
        ->create(['title' => 'Grande soirée', 'description' => 'Concert de saxophone en plein air.']);
    Event::factory()->published()->upcoming()
        ->create(['title' => 'Salon du livre', 'description' => 'Rencontres avec des auteurs.']);

    getJson('/api/v1/events?q=saxophone')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $event->id);
});

it('combine la recherche avec les autres filtres', function () {
    $abidjan = Venue::factory()->create(['city' => 'Abidjan']);
    $dakar = Venue::factory()->create(['city' => 'Dakar']);

    $attendu = Event::factory()->published()->upcoming()->for($abidjan)
        ->create(['title' => 'Festival jazz Abidjan', 'description' => 'Musique live.']);
    Event::factory()->published()->upcoming()->for($dakar)
        ->create(['title' => 'Festival jazz Dakar', 'description' => 'Musique live.']);

    getJson('/api/v1/events?q=jazz&filter[city]=Abidjan')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $attendu->id);
});

it('refuse une recherche de moins de 3 caractères avec une 422', function () {
    getJson('/api/v1/events?q=ja')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('q');
});
