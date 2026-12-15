<?php

use App\Models\Event;
use Illuminate\Support\Facades\Route;

use function Pest\Laravel\deleteJson;
use function Pest\Laravel\getJson;

it('renvoie une 404 au format du contrat pour une route inconnue', function () {
    getJson('/api/v1/route-inconnue')
        ->assertNotFound()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertExactJson([
            'type' => 'https://api.tickethub.test/errors/not-found',
            'title' => 'Ressource introuvable',
            'status' => 404,
            'detail' => 'Aucune route ne correspond à cette URL.',
        ]);
});

it('renvoie une 404 au format du contrat pour un événement en brouillon', function () {
    $draft = Event::factory()->draft()->create();

    getJson("/api/v1/events/{$draft->id}")
        ->assertNotFound()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('type', 'https://api.tickethub.test/errors/not-found')
        ->assertJsonPath('status', 404)
        ->assertJsonPath('detail', 'Aucune ressource ne correspond à cet identifiant.');
});

it('renvoie une 405 au format du contrat', function () {
    // BIL-302 : POST /events existe désormais ; DELETE /events reste non autorisé.
    deleteJson('/api/v1/events')
        ->assertMethodNotAllowed()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('type', 'https://api.tickethub.test/errors/method-not-allowed')
        ->assertJsonPath('status', 405);
});

it('détaille les champs fautifs d\'une 422 dans errors', function () {
    getJson('/api/v1/events?per_page=0')
        ->assertUnprocessable()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('type', 'https://api.tickethub.test/errors/validation')
        ->assertJsonPath('status', 422)
        ->assertJsonStructure(['type', 'title', 'status', 'detail', 'errors' => ['per_page']]);
});

it('masque la trace et le message interne d\'une 500 quand APP_DEBUG=false', function () {
    config(['app.debug' => false]);
    Route::get('/api/v1/test-erreur-500', fn () => throw new RuntimeException('secret interne'));

    $response = getJson('/api/v1/test-erreur-500')
        ->assertStatus(500)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertExactJson([
            'type' => 'https://api.tickethub.test/errors/internal',
            'title' => 'Erreur interne',
            'status' => 500,
            'detail' => 'Une erreur inattendue est survenue.',
        ]);

    expect($response->getContent())
        ->not->toContain('secret interne')
        ->not->toContain('trace');
});
