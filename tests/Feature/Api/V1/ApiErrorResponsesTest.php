<?php

use Illuminate\Support\Facades\Route;

it('returns a problem response for a missing API resource', function () {
    $this->getJson('/api/v1/events/999999999')
        ->assertNotFound()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('type', 'https://api.tickethub.test/errors/not-found')
        ->assertJsonPath('title', 'Ressource introuvable')
        ->assertJsonPath('status', 404)
        ->assertJsonPath('detail', 'La ressource demandée est introuvable.');
});

it('returns a problem response when an API method is not allowed', function () {
    $this->postJson('/api/v1/events')
        ->assertStatus(405)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonStructure(['type', 'title', 'status', 'detail'])
        ->assertJsonPath('type', 'https://api.tickethub.test/errors/method-not-allowed')
        ->assertJsonPath('status', 405)
        ->assertJsonPath('detail', 'La méthode HTTP utilisée n’est pas autorisée pour cette ressource.');
});

it('returns validation errors in the problem response', function () {
    $this->getJson('/api/v1/events?per_page=0')
        ->assertUnprocessable()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonStructure(['type', 'title', 'status', 'detail', 'errors' => ['per_page']])
        ->assertJsonPath('type', 'https://api.tickethub.test/errors/validation-error')
        ->assertJsonPath('status', 422)
        ->assertJsonPath('errors.per_page.0', 'The per page field must be at least 1.');
});

it('does not expose internal details in API server errors when debug is disabled', function () {
    Route::get('/api/testing/internal-error', function (): never {
        throw new RuntimeException('sensitive internal exception detail');
    });

    $originalDebug = config('app.debug');
    config(['app.debug' => false]);

    try {
        $response = $this->getJson('/api/testing/internal-error');
    } finally {
        config(['app.debug' => $originalDebug]);
    }

    $response
        ->assertStatus(500)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonStructure(['type', 'title', 'status', 'detail'])
        ->assertJsonPath('type', 'https://api.tickethub.test/errors/internal-server-error')
        ->assertJsonPath('status', 500)
        ->assertJsonPath('detail', 'Une erreur interne est survenue.')
        ->assertDontSee('sensitive internal exception detail')
        ->assertDontSee('RuntimeException')
        ->assertDontSee('Stack trace');
});

it('keeps web errors outside the API problem format', function () {
    $response = $this->get('/missing-web-page');

    $response->assertNotFound();

    expect($response->headers->get('Content-Type'))->not->toBe('application/problem+json');
});
