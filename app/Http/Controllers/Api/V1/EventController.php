<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\ListPublishedEvents;
use App\Actions\ShowPublishedEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ListEventsRequest;
use App\Http\Resources\V1\EventDetailResource;
use App\Http\Resources\V1\EventResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class EventController extends Controller
{
    public function index(
        ListEventsRequest $request,
        ListPublishedEvents $listPublishedEvents
    ): AnonymousResourceCollection {
        $perPage = (int) $request->validated('per_page', 15);

        return EventResource::collection($listPublishedEvents($perPage));
    }

    public function show(int $event, ShowPublishedEvent $showPublishedEvent): EventDetailResource
    {
        return EventDetailResource::make($showPublishedEvent($event));
    }
}
