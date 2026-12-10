<?php

namespace App\Actions;

use App\Models\Event;

class ShowPublishedEvent
{
    /**
     * Lève une ModelNotFoundException (404) si l'événement n'existe pas
     * ou n'est pas publié.
     */
    public function handle(int $id): Event
    {
        return Event::query()
            ->published()
            ->with([
                'venue',
                'ticketCategories' => fn ($query) => $query
                    ->withCount('tickets')
                    ->orderBy('price')
                    ->orderBy('id'),
            ])
            ->findOrFail($id);
    }
}
