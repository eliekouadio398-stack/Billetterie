<?php

namespace App\Http\Resources\V1;

use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Event
 */
class EventResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Event $event */
        $event = $this->resource;

        return [
            'id' => $event->getKey(),
            'title' => $event->title,
            'category' => $event->category->value,
            'starts_at' => $event->starts_at->toIso8601String(),
            'venue' => VenueResource::make($this->whenLoaded('venue')),
        ];
    }
}
