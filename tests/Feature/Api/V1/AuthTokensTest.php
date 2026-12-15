<?php

use App\Models\User;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\PersonalAccessToken;

use function Pest\Laravel\deleteJson;
use function Pest\Laravel\postJson;

/*
| BIL-301 — Émettre et révoquer des jetons.
*/

function connexion(string $email, string $password = 'password'): TestResponse
{
    return postJson('/api/v1/auth/tokens', [
        'email' => $email,
        'password' => $password,
        'device_name' => 'tests',
    ]);
}

it('émet un jeton avec des identifiants valides', function () {
    $user = User::factory()->customer()->create(['email' => 'client@test.ci']);

    connexion('client@test.ci')
        ->assertCreated()
        ->assertJsonStructure(['token', 'abilities']);

    expect($user->tokens()->count())->toBe(1);
});

it("donne l'ability events:write au jeton d'un organisateur", function () {
    User::factory()->organizer()->create(['email' => 'orga@test.ci']);

    $token = connexion('orga@test.ci')->assertCreated()->json('token');

    expect(PersonalAccessToken::findToken($token)?->abilities)->toBe(['events:write']);
});

it("ne donne aucune ability au jeton d'un client", function () {
    User::factory()->customer()->create(['email' => 'client@test.ci']);

    $token = connexion('client@test.ci')->assertCreated()->json('token');

    expect(PersonalAccessToken::findToken($token)?->abilities)->toBe([]);
});

it('refuse des identifiants faux sans dire lequel est faux', function () {
    User::factory()->create(['email' => 'client@test.ci']);

    $mauvaisMotDePasse = connexion('client@test.ci', 'faux')
        ->assertUnauthorized()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('type', 'https://api.tickethub.test/errors/unauthenticated')
        ->assertJsonPath('status', 401);

    $emailInconnu = connexion('inconnu@test.ci')->assertUnauthorized();

    expect($emailInconnu->json())->toBe($mauvaisMotDePasse->json());
});

it('exige email, password et device_name', function () {
    postJson('/api/v1/auth/tokens', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email', 'password', 'device_name']);
});

it('révoque le jeton courant, qui ne fonctionne plus ensuite', function () {
    User::factory()->create(['email' => 'client@test.ci']);
    $token = connexion('client@test.ci')->json('token');

    deleteJson('/api/v1/auth/tokens/current', [], ['Authorization' => "Bearer {$token}"])
        ->assertNoContent();

    expect(PersonalAccessToken::findToken($token))->toBeNull();

    app('auth')->forgetGuards();

    deleteJson('/api/v1/auth/tokens/current', [], ['Authorization' => "Bearer {$token}"])
        ->assertUnauthorized()
        ->assertJsonPath('type', 'https://api.tickethub.test/errors/unauthenticated');
});

it('refuse la révocation sans jeton', function () {
    deleteJson('/api/v1/auth/tokens/current')->assertUnauthorized();
});

it('limite la connexion à 5 tentatives par minute', function () {
    User::factory()->create(['email' => 'client@test.ci']);

    foreach (range(1, 5) as $tentative) {
        connexion('client@test.ci', 'faux')->assertUnauthorized();
    }

    connexion('client@test.ci', 'faux')
        ->assertTooManyRequests()
        ->assertHeader('Retry-After');
});
