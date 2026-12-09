<?php

use App\Enums\EventCategory;
use App\Models\Event;
use App\Models\Venue;

use function Pest\Laravel\getJson;

it('filtre par ville', function () {
    $abidjan = Venue::factory()->create(['city' => 'Abidjan']);
    $dakar = Venue::factory()->create(['city' => 'Dakar']);
    $attendu = Event::factory()->published()->upcoming()->for($abidjan)->create();
    Event::factory()->published()->upcoming()->for($dakar)->create();

    getJson('/api/v1/events?filter[city]=Abidjan')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $attendu->id);
});

it('filtre par catégorie', function () {
    $attendu = Event::factory()->published()->upcoming()->create(['category' => EventCategory::Concert]);
    Event::factory()->published()->upcoming()->create(['category' => EventCategory::Sport]);

    getJson('/api/v1/events?filter[category]=concert')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $attendu->id);
});

it('filtre par plage de dates', function () {
    Event::factory()->published()->create(['starts_at' => now()->addDays(2)]);
    $attendu = Event::factory()->published()->create(['starts_at' => now()->addDays(10)]);
    Event::factory()->published()->create(['starts_at' => now()->addDays(30)]);

    $apres = now()->addDays(5)->toDateString();
    $avant = now()->addDays(20)->toDateString();

    getJson("/api/v1/events?filter[starts_after]={$apres}&filter[starts_before]={$avant}")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $attendu->id);
});

it('accepte starts_before seul', function () {
    Event::factory()->published()->create(['starts_at' => now()->addDays(2)]);
    Event::factory()->published()->create(['starts_at' => now()->addDays(30)]);

    $avant = now()->addDays(10)->toDateString();

    getJson("/api/v1/events?filter[starts_before]={$avant}")
        ->assertOk()
        ->assertJsonCount(1, 'data');
});

it('combine ville, catégorie et dates', function () {
    $abidjan = Venue::factory()->create(['city' => 'Abidjan']);
    $dakar = Venue::factory()->create(['city' => 'Dakar']);

    $attendu = Event::factory()->published()->for($abidjan)
        ->create(['category' => EventCategory::Concert, 'starts_at' => now()->addDays(10)]);
    Event::factory()->published()->for($dakar)
        ->create(['category' => EventCategory::Concert, 'starts_at' => now()->addDays(10)]);
    Event::factory()->published()->for($abidjan)
        ->create(['category' => EventCategory::Sport, 'starts_at' => now()->addDays(10)]);
    Event::factory()->published()->for($abidjan)
        ->create(['category' => EventCategory::Concert, 'starts_at' => now()->addDays(40)]);

    $avant = now()->addDays(20)->toDateString();

    getJson("/api/v1/events?filter[city]=Abidjan&filter[category]=concert&filter[starts_before]={$avant}")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $attendu->id);
});

it('refuse un filtre invalide avec une 422 au format du contrat', function (string $query, string $champ) {
    getJson("/api/v1/events?{$query}")
        ->assertUnprocessable()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('status', 422)
        ->assertJsonValidationErrors($champ);
})->with([
    'filtre inconnu' => ['filter[organizer_id]=1', 'filter'],
    'catégorie hors enum' => ['filter[category]=cinema', 'filter.category'],
    'date invalide' => ['filter[starts_after]=pas-une-date', 'filter.starts_after'],
    'plage inversée' => ['filter[starts_after]=2027-02-01&filter[starts_before]=2027-01-01', 'filter.starts_before'],
]);
