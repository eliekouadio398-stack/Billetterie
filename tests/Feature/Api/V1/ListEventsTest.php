<?php

use App\Models\Event;
use Illuminate\Support\Facades\DB;

use function Pest\Laravel\getJson;

it('liste uniquement les événements publiés et à venir', function () {
    Event::factory()->published()->upcoming()->count(3)->create();
    Event::factory()->draft()->upcoming()->create();
    Event::factory()->cancelled()->upcoming()->create();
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

it('trie par date de début croissante', function () {
    $tard = Event::factory()->published()->create(['starts_at' => now()->addDays(30)]);
    $tot = Event::factory()->published()->create(['starts_at' => now()->addDays(2)]);
    $milieu = Event::factory()->published()->create(['starts_at' => now()->addDays(10)]);

    getJson('/api/v1/events')
        ->assertOk()
        ->assertJsonPath('data.0.id', $tot->id)
        ->assertJsonPath('data.1.id', $milieu->id)
        ->assertJsonPath('data.2.id', $tard->id);
});

it('expose la date au format ISO 8601', function () {
    $event = Event::factory()->published()->create(['starts_at' => now()->addDays(5)]);

    getJson('/api/v1/events')
        ->assertOk()
        ->assertJsonPath('data.0.starts_at', $event->starts_at->toIso8601String());
});

it('pagine à 15 par défaut', function () {
    Event::factory()->published()->upcoming()->count(20)->create();

    getJson('/api/v1/events')
        ->assertOk()
        ->assertJsonCount(15, 'data')
        ->assertJsonPath('meta.per_page', 15);
});

it('accepte per_page entre 1 et 100', function () {
    Event::factory()->published()->upcoming()->count(5)->create();

    getJson('/api/v1/events?per_page=2')
        ->assertOk()
        ->assertJsonCount(2, 'data');
});

it('refuse un per_page invalide', function (string $value) {
    getJson("/api/v1/events?per_page=$value")
        ->assertUnprocessable()
        ->assertJsonValidationErrors('per_page');
})->with([
    'zéro' => '0',
    'trop grand' => '101',
    'négatif' => '-5',
    'texte' => 'abc',
]);

it('charge les lieux en eager loading : requêtes SQL constantes', function () {
    Event::factory()->published()->upcoming()->count(3)->create();

    DB::enableQueryLog();
    getJson('/api/v1/events')
        ->assertOk()
        ->assertJsonStructure(['data' => ['*' => ['venue' => ['id', 'name', 'city']]]]);
    $avec3 = count(DB::getQueryLog());

    Event::factory()->published()->upcoming()->count(10)->create();

    DB::flushQueryLog();
    getJson('/api/v1/events')
        ->assertOk()
        ->assertJsonStructure(['data' => ['*' => ['venue' => ['id', 'name', 'city']]]]);
    $avec13 = count(DB::getQueryLog());

    expect($avec13)->toBe($avec3);
});
