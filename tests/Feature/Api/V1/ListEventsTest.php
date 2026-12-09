<?php

use App\Models\Event;
use Illuminate\Support\Facades\DB;

use function Pest\Laravel\getJson;

it('liste uniquement les événements publiés et à venir', function () {
    Event::factory()->published()->upcoming()->count(3)->create();
    Event::factory()->draft()->upcoming()->create();
    Event::factory()->published()->past()->create();

    getJson('/api/v1/events')
        ->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonStructure([
            'data' => [['id', 'title', 'category', 'starts_at', 'venue' => ['id', 'name', 'city']]],
            'links',
            'meta',
        ]);
});

it('trie les événements par date de début croissante', function () {
    $dans3Jours = Event::factory()->published()->create(['starts_at' => now()->addDays(3)]);
    $demain = Event::factory()->published()->create(['starts_at' => now()->addDay()]);
    $dans2Jours = Event::factory()->published()->create(['starts_at' => now()->addDays(2)]);

    $ids = getJson('/api/v1/events')->assertOk()->json('data.*.id');

    expect($ids)->toBe([$demain->id, $dans2Jours->id, $dans3Jours->id]);
});

it('expose starts_at au format ISO 8601', function () {
    $event = Event::factory()->published()->upcoming()->create();

    getJson('/api/v1/events')
        ->assertOk()
        ->assertJsonPath('data.0.starts_at', $event->starts_at->toIso8601String());
});

it('pagine par 15 par défaut', function () {
    Event::factory()->published()->upcoming()->count(20)->create();

    getJson('/api/v1/events')
        ->assertOk()
        ->assertJsonCount(15, 'data')
        ->assertJsonPath('meta.per_page', 15)
        ->assertJsonPath('meta.total', 20);
});

it('accepte per_page entre 1 et 100', function () {
    Event::factory()->published()->upcoming()->count(8)->create();

    getJson('/api/v1/events?per_page=5')
        ->assertOk()
        ->assertJsonCount(5, 'data')
        ->assertJsonPath('meta.per_page', 5);
});

it('refuse un per_page invalide avec une 422', function (mixed $perPage) {
    getJson('/api/v1/events?per_page='.$perPage)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('per_page');
})->with([0, 101, 'abc']);

it('charge les lieux sans requête N+1', function () {
    Event::factory()->published()->upcoming()->count(2)->create();

    DB::enableQueryLog();
    getJson('/api/v1/events')->assertOk();
    $avec2 = count(DB::getQueryLog());

    Event::factory()->published()->upcoming()->count(10)->create();

    DB::flushQueryLog();
    getJson('/api/v1/events')->assertOk();
    $avec12 = count(DB::getQueryLog());

    expect($avec12)->toBe($avec2);
});
