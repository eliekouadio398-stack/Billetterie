<?php

namespace App\Http\Resources\V1;

use App\Models\Event;
use Illuminate\Http\Request;

/**
 * @mixin Event
 */
class EventDetailResource extends EventResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'description' => $this->description,
            'ticket_categories' => TicketCategoryResource::collection(
                $this->whenLoaded('ticketCategories'),
            ),
        ];
    }
}
