<?php

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\TicketCategory;
use App\Models\User;
use App\Models\Venue;
use Laravel\Sanctum\Sanctum;

use function Pest\Laravel\patchJson;
use function Pest\Laravel\postJson;

/*
| BIL-302 — Gérer ses événements en tant qu'organisateur.
*/

function nouvelEvenement(): array
{
    return [
        'venue_id' => Venue::factory()->create()->id,
        'title' => 'Festival des grillades',
        'description' => 'Trois jours de musique à Abidjan.',
        'category' => 'festival',
        'starts_at' => now()->addMonth()->toDateTimeString(),
        'ends_at' => now()->addMonth()->addHours(5)->toDateTimeString(),
    ];
}

// ---- Créer : 201, 401, 403, 422 ----

it("crée l'événement en brouillon avec l'utilisateur comme organisateur", function () {
    $organisateur = User::factory()->organizer()->create();
    Sanctum::actingAs($organisateur, ['events:write']);

    $id = postJson('/api/v1/events', nouvelEvenement())
        ->assertCreated()
        ->assertJsonPath('data.status', 'draft')
        ->assertJsonPath('data.organizer_id', $organisateur->id)
        ->json('data.id');

    expect(Event::find($id)?->status)->toBe(EventStatus::Draft);
});

it('refuse la création sans jeton avec une 401', function () {
    postJson('/api/v1/events', nouvelEvenement())
        ->assertUnauthorized()
        ->assertJsonPath('type', 'https://api.tickethub.test/errors/unauthenticated');
});

it('refuse la création avec un jeton sans events:write avec une 403', function () {
    Sanctum::actingAs(User::factory()->organizer()->create(), []);

    postJson('/api/v1/events', nouvelEvenement())
        ->assertForbidden()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('type', 'https://api.tickethub.test/errors/forbidden');
});

it('refuse la création par un client même avec events:write', function () {
    Sanctum::actingAs(User::factory()->customer()->create(), ['events:write']);

    postJson('/api/v1/events', nouvelEvenement())->assertForbidden();
});

it('refuse des données invalides avec une 422', function () {
    Sanctum::actingAs(User::factory()->organizer()->create(), ['events:write']);

    postJson('/api/v1/events', [...nouvelEvenement(), 'category' => 'pique-nique', 'starts_at' => '2020-01-01'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['category', 'starts_at']);
});

// ---- Modifier : propriétaire, admin, autre organisateur ----

it("laisse l'organisateur modifier son événement", function () {
    $event = Event::factory()->draft()->create();
    Sanctum::actingAs($event->organizer, ['events:write']);

    patchJson("/api/v1/events/{$event->id}", ['title' => 'Nouveau titre'])
        ->assertOk()
        ->assertJsonPath('data.title', 'Nouveau titre');
});

it('laisse un admin modifier n\'importe quel événement', function () {
    $event = Event::factory()->draft()->create();
    Sanctum::actingAs(User::factory()->admin()->create(), ['events:write']);

    patchJson("/api/v1/events/{$event->id}", ['title' => 'Corrigé par l\'admin'])->assertOk();
});

it("interdit à un autre organisateur de modifier l'événement avec une 403", function () {
    $event = Event::factory()->draft()->create();
    Sanctum::actingAs(User::factory()->organizer()->create(), ['events:write']);

    patchJson("/api/v1/events/{$event->id}", ['title' => 'Piraté'])->assertForbidden();

    expect($event->fresh()?->title)->not->toBe('Piraté');
});

it('ne permet pas de changer le statut par PATCH', function () {
    $event = Event::factory()->draft()->create();
    Sanctum::actingAs($event->organizer, ['events:write']);

    patchJson("/api/v1/events/{$event->id}", ['status' => 'published'])
        ->assertOk()
        ->assertJsonPath('data.status', 'draft');
});

it('renvoie une 404 pour un événement inexistant', function () {
    Sanctum::actingAs(User::factory()->organizer()->create(), ['events:write']);

    patchJson('/api/v1/events/999999', ['title' => 'X'])->assertNotFound();
});

// ---- Publier ----

it('publie un événement prêt', function () {
    $event = Event::factory()->draft()->upcoming()->create();
    TicketCategory::factory()->for($event)->create();
    Sanctum::actingAs($event->organizer, ['events:write']);

    postJson("/api/v1/events/{$event->id}/publish")
        ->assertOk()
        ->assertJsonPath('data.status', 'published');

    expect($event->fresh()?->status)->toBe(EventStatus::Published);
});

it('refuse de publier sans catégorie de billets avec une 422', function () {
    $event = Event::factory()->draft()->upcoming()->create();
    Sanctum::actingAs($event->organizer, ['events:write']);

    postJson("/api/v1/events/{$event->id}/publish")
        ->assertUnprocessable()
        ->assertJsonPath('errors.ticket_categories.0', 'Ajoutez au moins une catégorie de billets avant de publier l\'événement.');
});

it('refuse de publier un événement dont la date est passée avec une 422', function () {
    $event = Event::factory()->draft()->past()->create();
    TicketCategory::factory()->for($event)->create();
    Sanctum::actingAs($event->organizer, ['events:write']);

    postJson("/api/v1/events/{$event->id}/publish")
        ->assertUnprocessable()
        ->assertJsonPath('errors.starts_at.0', 'La date de début doit être dans le futur pour publier l\'événement.');
});

it("interdit à un autre organisateur de publier l'événement avec une 403", function () {
    $event = Event::factory()->draft()->upcoming()->create();
    TicketCategory::factory()->for($event)->create();
    Sanctum::actingAs(User::factory()->organizer()->create(), ['events:write']);

    postJson("/api/v1/events/{$event->id}/publish")->assertForbidden();

    expect($event->fresh()?->status)->toBe(EventStatus::Draft);
});
