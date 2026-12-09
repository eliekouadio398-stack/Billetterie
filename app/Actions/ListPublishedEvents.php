<?php

namespace App\Actions;

use App\Enums\EventStatus;
use App\Models\Event;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListPublishedEvents
{
    public function __invoke(int $perPage = 15): LengthAwarePaginator
    {
        return Event::query()
            ->with('venue:id,name,city')
            ->where('status', EventStatus::Published->value)
            ->where('starts_at', '>', now())
            ->orderBy('starts_at')
            ->paginate($perPage);
    }
}
