<?php

use App\Models\Event;
use App\Models\Ticket;
use App\Models\TicketCategory;

use function Pest\Laravel\getJson;

it('affiche le détail d\'un événement publié avec ses catégories', function () {
    $event = Event::factory()->published()->create();
    TicketCategory::factory()->for($event)->quota(10)->create(['name' => 'Standard', 'price' => 5000]);
    TicketCategory::factory()->for($event)->quota(5)->create(['name' => 'VIP', 'price' => 25000]);

    getJson("/api/v1/events/{$event->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $event->id)
        ->assertJsonCount(2, 'data.ticket_categories')
        ->assertJsonStructure([
            'data' => [
                'id', 'title', 'category', 'starts_at', 'description', 'venue' => ['id', 'name', 'city'],
                'ticket_categories' => [['id', 'name', 'price', 'remaining']],
            ],
        ]);
});

it('calcule les places restantes à partir des billets émis', function () {
    $event = Event::factory()->published()->create();
    $category = TicketCategory::factory()->for($event)->quota(10)->create(['name' => 'Standard']);
    Ticket::factory()->count(3)->for($category)->create();

    getJson("/api/v1/events/{$event->id}")
        ->assertOk()
        ->assertJsonPath('data.ticket_categories.0.name', 'Standard')
        ->assertJsonPath('data.ticket_categories.0.remaining', 7);
});

it('indique 0 place restante quand la catégorie est complète', function () {
    $event = Event::factory()->published()->create();
    $category = TicketCategory::factory()->for($event)->quota(2)->create();
    Ticket::factory()->count(2)->for($category)->create();

    getJson("/api/v1/events/{$event->id}")
        ->assertOk()
        ->assertJsonPath('data.ticket_categories.0.remaining', 0);
});

it('renvoie 404 pour un événement en brouillon', function () {
    $event = Event::factory()->draft()->create();

    getJson("/api/v1/events/{$event->id}")->assertNotFound();
});

it('renvoie 404 pour un événement annulé', function () {
    $event = Event::factory()->cancelled()->create();

    getJson("/api/v1/events/{$event->id}")->assertNotFound();
});

it('renvoie 404 pour un événement inexistant', function (string $id) {
    getJson("/api/v1/events/$id")->assertNotFound();
})->with(['inconnu' => '99999999', 'pas un nombre' => 'abc']);
