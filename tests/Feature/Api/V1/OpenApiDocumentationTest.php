<?php

use Illuminate\Support\Facades\Gate;

use function Pest\Laravel\getJson;

/*
| BIL-205 — La spécification OpenAPI générée par Scramble décrit bien le contrat.
| Hors environnement « local », Scramble protège /docs par la gate viewApiDocs.
*/

beforeEach(function () {
    Gate::define('viewApiDocs', fn ($user = null) => true);
});

it('publie la spécification OpenAPI des deux endpoints', function () {
    getJson('/docs/api.json')
        ->assertOk()
        ->assertJsonPath('paths./v1/events.get.operationId', 'v1.events.index')
        ->assertJsonPath('paths./v1/events/{event}.get.operationId', 'v1.events.show');
});

it('documente les paramètres de filtre avec leurs valeurs autorisées', function () {
    $parametres = collect(getJson('/docs/api.json')->json('paths./v1/events.get.parameters'))
        ->keyBy('name');

    expect($parametres->keys()->all())->toContain(
        'filter[city]', 'filter[category]', 'filter[starts_after]', 'filter[starts_before]',
        'filter[price_max]', 'filter[available]', 'q', 'sort', 'per_page',
    )
        ->and($parametres['sort']['schema']['enum'])
        ->toBe(['starts_at', '-starts_at', 'title', '-title', 'price', '-price']);
});

it('documente la 422 au format du contrat', function () {
    $schema = getJson('/docs/api.json')
        ->json('paths./v1/events.get.responses.422.content.application/problem+json.schema');

    expect(array_keys($schema['properties']))->toBe(['type', 'title', 'status', 'detail', 'errors']);
});

it('documente la 404 au format du contrat', function () {
    $schema = getJson('/docs/api.json')
        ->json('paths./v1/events/{event}.get.responses.404.content.application/problem+json.schema');

    expect(array_keys($schema['properties']))->toBe(['type', 'title', 'status', 'detail']);
});
