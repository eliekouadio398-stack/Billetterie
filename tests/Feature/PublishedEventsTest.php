<?php

use App\Models\Event;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;

it('lists only published future events in start-time order with their venue', function () {
    $later = Event::factory()->published()->create([
        'title' => 'Later event',
        'starts_at' => now()->addDays(3),
    ]);
    $first = Event::factory()->published()->create([
        'title' => 'First event',
        'starts_at' => now()->addDay(),
    ]);
    $draft = Event::factory()->draft()->create([
        'starts_at' => now()->addDay(),
    ]);
    $past = Event::factory()->published()->past()->create();
    $cancelled = Event::factory()->cancelled()->create([
        'starts_at' => now()->addDay(),
    ]);

    $response = $this->getJson('/api/v1/events');

    $response
        ->assertOk()
        ->assertJsonStructure([
            'data' => [
                ['id', 'title', 'category', 'starts_at', 'venue' => ['id', 'name', 'city']],
            ],
            'links' => ['first', 'last', 'prev', 'next'],
            'meta' => ['current_page', 'per_page', 'total'],
        ])
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.id', $first->id)
        ->assertJsonPath('data.0.title', 'First event')
        ->assertJsonPath('data.0.category', $first->category->value)
        ->assertJsonPath('data.0.starts_at', $first->starts_at->toIso8601String())
        ->assertJsonPath('data.0.venue.id', $first->venue_id)
        ->assertJsonPath('data.0.venue.name', $first->venue->name)
        ->assertJsonPath('data.0.venue.city', $first->venue->city)
        ->assertJsonPath('data.1.id', $later->id)
        ->assertJsonMissing(['id' => $draft->id])
        ->assertJsonMissing(['id' => $past->id])
        ->assertJsonMissing(['id' => $cancelled->id]);
});

it('uses fifteen events per page by default', function () {
    $organizer = User::factory()->organizer()->create();
    $venue = Venue::factory()->create();

    Event::factory()->count(16)->published()->create([
        'organizer_id' => $organizer->id,
        'venue_id' => $venue->id,
    ]);

    $this->getJson('/api/v1/events')
        ->assertOk()
        ->assertJsonCount(15, 'data')
        ->assertJsonPath('meta.per_page', 15)
        ->assertJsonPath('meta.total', 16);
});

it('accepts per-page values from one to one hundred', function () {
    $this->getJson('/api/v1/events?per_page=1')
        ->assertOk()
        ->assertJsonPath('meta.per_page', 1);

    $this->getJson('/api/v1/events?per_page=100')
        ->assertOk()
        ->assertJsonPath('meta.per_page', 100);
});

it('rejects invalid per-page values', function () {
    foreach ([0, 101, 'not-a-number'] as $perPage) {
        $this->getJson('/api/v1/events?per_page='.$perPage)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('per_page');
    }
});

it('keeps venue query count constant as the number of returned events grows', function () {
    $organizer = User::factory()->organizer()->create();
    $venue = Venue::factory()->create();

    Event::factory()->count(16)->published()->create([
        'organizer_id' => $organizer->id,
        'venue_id' => $venue->id,
    ]);

    $queries = [];
    DB::listen(function (QueryExecuted $query) use (&$queries): void {
        $queries[] = $query->sql;
    });

    $this->getJson('/api/v1/events?per_page=1')->assertOk()->assertJsonCount(1, 'data');
    $singleEventQueryCount = count($queries);

    $queries = [];
    $this->getJson('/api/v1/events?per_page=100')->assertOk()->assertJsonCount(16, 'data');
    $multipleEventsQueryCount = count($queries);

    expect($multipleEventsQueryCount)->toBe($singleEventQueryCount);
});
