<?php

namespace App\Http\Resources\V1;

use App\Models\Event;
use App\Models\Venue;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

class EventResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Event $event */
        $event = $this->resource;

        /** @var Venue $venue */
        $venue = $event->getRelation('venue');

        return [
            'id' => $event->getKey(),
            'title' => $event->title,
            'category' => $event->getRawOriginal('category'),
            'starts_at' => Carbon::parse($event->starts_at)->toISOString(),
            'venue' => [
                'id' => $venue->getKey(),
                'name' => $venue->name,
                'city' => $venue->city,
            ],
        ];
    }
}
