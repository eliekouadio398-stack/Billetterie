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
    public function index(ListEventsRequest $request, ListPublishedEvents $action): AnonymousResourceCollection
    {
        $events = $action->handle(
            perPage: $request->integer('per_page', 15),
        );

        return EventResource::collection($events);
    }

    public function show(int $event, ShowPublishedEvent $action): EventDetailResource
    {
        return EventDetailResource::make($action->handle($event));
    }
}
