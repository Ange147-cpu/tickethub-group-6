<?php

use App\Models\Event;
use App\Models\Ticket;
use App\Models\TicketCategory;
use Illuminate\Support\Facades\DB;

use function Pest\Laravel\getJson;

it('affiche un événement publié avec ses catégories de billets', function () {
    $event = Event::factory()->published()->upcoming()->create();
    $vip = TicketCategory::factory()->for($event)->quota(10)->create(['name' => 'VIP']);
    Ticket::factory()->count(3)->for($vip)->create();

    getJson("/api/v1/events/{$event->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $event->id)
        ->assertJsonStructure([
            'data' => [
                'id', 'title', 'category', 'starts_at',
                'venue' => ['id', 'name', 'city'],
                'ticket_categories' => [['id', 'name', 'price', 'currency', 'remaining']],
            ],
        ])
        ->assertJsonPath('data.ticket_categories.0.name', 'VIP')
        ->assertJsonPath('data.ticket_categories.0.remaining', 7);
});

it('renvoie une 404 pour un événement en brouillon', function () {
    $draft = Event::factory()->draft()->create();

    getJson("/api/v1/events/{$draft->id}")->assertNotFound();
});

it('renvoie une 404 pour un événement inexistant', function () {
    getJson('/api/v1/events/999999')->assertNotFound();
});

it('calcule remaining par agrégat, sans charger les billets', function () {
    $event = Event::factory()->published()->upcoming()->create();
    $category = TicketCategory::factory()->for($event)->quota(100)->create();
    Ticket::factory()->count(2)->for($category)->create();

    DB::enableQueryLog();
    getJson("/api/v1/events/{$event->id}")->assertOk();
    $avec2Billets = count(DB::getQueryLog());

    Ticket::factory()->count(20)->for($category)->create();

    DB::flushQueryLog();
    getJson("/api/v1/events/{$event->id}")
        ->assertOk()
        ->assertJsonPath('data.ticket_categories.0.remaining', 78);
    $avec22Billets = count(DB::getQueryLog());

    expect($avec22Billets)->toBe($avec2Billets);
});
