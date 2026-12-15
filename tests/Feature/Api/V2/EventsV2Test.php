<?php

use App\Models\Event;
use App\Models\TicketCategory;
use Illuminate\Support\Facades\Gate;

use function Pest\Laravel\getJson;

/*
| BIL-304 — Catalogue en v2 : prix au format { amount, currency }.
| Les tests v1 ne sont pas modifiés : ils prouvent que la v1 n'est pas cassée.
*/

it('expose price_from au format { amount, currency } dans la liste', function () {
    $event = Event::factory()->published()->upcoming()->create();
    TicketCategory::factory()->for($event)->create(['price' => 25000, 'currency' => 'XOF']);
    TicketCategory::factory()->for($event)->create(['price' => 15000, 'currency' => 'XOF']);

    getJson('/api/v2/events')
        ->assertOk()
        ->assertJsonPath('data.0.price_from', ['amount' => 15000, 'currency' => 'XOF']);
});

it('expose les prix des catégories au format { amount, currency } dans le détail', function () {
    $event = Event::factory()->published()->upcoming()->create();
    TicketCategory::factory()->for($event)->create(['name' => 'VIP', 'price' => 25000, 'currency' => 'XOF']);

    getJson("/api/v2/events/{$event->id}")
        ->assertOk()
        ->assertJsonPath('data.ticket_categories.0.price', ['amount' => 25000, 'currency' => 'XOF'])
        ->assertJsonMissingPath('data.ticket_categories.0.currency');
});

it('exprime le montant dans la plus petite unité de la devise (centimes pour l\'euro)', function () {
    $event = Event::factory()->published()->upcoming()->create();
    TicketCategory::factory()->for($event)->create(['price' => 12.5, 'currency' => 'EUR']);

    getJson("/api/v2/events/{$event->id}")
        ->assertOk()
        ->assertJsonPath('data.ticket_categories.0.price', ['amount' => 1250, 'currency' => 'EUR']);
});

it('garde le prix au format v1 sur /api/v1', function () {
    $event = Event::factory()->published()->upcoming()->create();
    TicketCategory::factory()->for($event)->create(['price' => 15000]);

    expect(getJson("/api/v1/events/{$event->id}")->json('data.ticket_categories.0.price'))
        ->toBeString();
});

it('réutilise la même validation que la v1', function () {
    getJson('/api/v2/events?per_page=0')
        ->assertUnprocessable()
        ->assertJsonPath('type', 'https://api.tickethub.test/errors/validation');
});

it('renvoie une 404 au format du contrat pour un événement en brouillon', function () {
    $draft = Event::factory()->draft()->create();

    getJson("/api/v2/events/{$draft->id}")
        ->assertNotFound()
        ->assertJsonPath('type', 'https://api.tickethub.test/errors/not-found');
});

it('présente les deux versions dans la documentation OpenAPI', function () {
    Gate::define('viewApiDocs', fn ($user = null) => true);

    getJson('/docs/api.json')
        ->assertOk()
        ->assertJsonPath('paths./v1/events.get.operationId', 'v1.events.index')
        ->assertJsonPath('paths./v2/events.get.operationId', 'v2.events.index')
        ->assertJsonPath('paths./v2/events/{event}.get.operationId', 'v2.events.show');
});
