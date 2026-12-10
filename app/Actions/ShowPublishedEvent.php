<?php

namespace App\Actions;

use App\Enums\EventStatus;
use App\Models\Event;

class ShowPublishedEvent
{
    /**
     * Lève une ModelNotFoundException (404) si l'événement n'existe pas
     * ou n'est pas publié.
     */
    public function __invoke(int $id): Event
    {
        return Event::query()
            ->where('status', EventStatus::Published->value)
            ->with([
                'venue:id,name,city',
                'ticketCategories' => fn ($query) => $query
                    ->withCount('tickets')
                    ->orderBy('price')
                    ->orderBy('id'),
            ])
            ->findOrFail($id);
    }
}
