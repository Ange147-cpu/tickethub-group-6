<?php

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

use function Pest\Laravel\getJson;

/*
| BIL-303 — Limiter le débit de l'API.
*/

it('applique le limiteur api à tout le groupe /api/v1', function () {
    getJson('/api/v1/events')
        ->assertOk()
        ->assertHeader('X-RateLimit-Limit', config()->integer('api.rate_limit'));
});

it('lit la limite dans la configuration (API_RATE_LIMIT)', function () {
    config(['api.rate_limit' => 3]);

    getJson('/api/v1/events')->assertOk()->assertHeader('X-RateLimit-Limit', 3);
});

it('répond 429 au format du contrat avec Retry-After une fois la limite dépassée', function () {
    // Astuce du cours : on abaisse la limite dans le test.
    RateLimiter::for('api', fn (Request $request) => Limit::perMinute(2)->by($request->ip()));

    getJson('/api/v1/events')->assertOk();
    getJson('/api/v1/events')->assertOk();

    getJson('/api/v1/events')
        ->assertTooManyRequests()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertHeader('Retry-After')
        ->assertJsonPath('type', 'https://api.tickethub.test/errors/too-many-requests')
        ->assertJsonPath('status', 429);
});
