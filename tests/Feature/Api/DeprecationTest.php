<?php

use App\Models\Event;

use function Pest\Laravel\deleteJson;
use function Pest\Laravel\get;
use function Pest\Laravel\getJson;

/*
| BIL-305 — Annoncer la dépréciation de la v1.
*/

dataset('réponses v1', [
    'liste (200)' => ['/api/v1/events', 200],
    'validation (422)' => ['/api/v1/events?per_page=0', 422],
    'événement inexistant (404)' => ['/api/v1/events/999999', 404],
    'route inconnue (404)' => ['/api/v1/route-inconnue', 404],
]);

it('ajoute Deprecation, Sunset et Link à toutes les réponses v1, erreurs comprises', function (string $url, int $status) {
    getJson($url)
        ->assertStatus($status)
        ->assertHeader('Deprecation', '@1801440000')
        ->assertHeader('Sunset', 'Fri, 30 Apr 2027 23:59:59 GMT')
        ->assertHeader('Link', '</api/v2/events>; rel="successor-version"');
})->with('réponses v1');

it('ajoute aussi les en-têtes sur une 401 de la v1', function () {
    deleteJson('/api/v1/auth/tokens/current')
        ->assertUnauthorized()
        ->assertHeader('Deprecation', '@1801440000');
});

it("n'ajoute pas ces en-têtes aux réponses v2", function () {
    $event = Event::factory()->published()->upcoming()->create();

    foreach (['/api/v2/events', "/api/v2/events/{$event->id}", '/api/v2/events/999999'] as $url) {
        getJson($url)
            ->assertHeaderMissing('Deprecation')
            ->assertHeaderMissing('Sunset')
            ->assertHeaderMissing('Link');
    }
});

it("n'ajoute pas ces en-têtes hors de l'API", function () {
    get('/up')->assertOk()->assertHeaderMissing('Deprecation');
});
