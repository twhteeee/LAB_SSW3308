<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListEventsRequest;
use App\Http\Requests\SaveEventRequest;
use App\Http\Resources\V1\EventResource;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

class EventController extends Controller
{
    public function index(ListEventsRequest $request)
    {
        $sort = $request->validated('sort', 'starts_at');
        $column = ltrim($sort, '-');                       // safe: validated against the allowlist
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';

        $events = Event::query()
            ->where('status', 'published')
            ->when($request->validated('filter.category'), fn ($q, $v) => $q->where('category', $v))
            ->when($request->validated('filter.search'),
                fn ($q, $v) => $q->where('title', 'like', '%'.addcslashes($v, '%_\\').'%'))
            ->when($request->boolean('filter.available'),
                fn ($q) => $q->whereColumn('seats_taken', '<', 'capacity'))
            ->orderBy($column, $direction)
            ->orderBy('id')
            ->paginate($request->validated('per_page', 10))
            ->withQueryString();

        return EventResource::collection($events);         // adds data, links, meta
    }

    public function show(Request $request, Event $event)
    {
        // Public route, so ask the Sanctum guard explicitly who (if anyone) is calling
        Gate::forUser($request->user('sanctum'))->authorize('view', $event);

        return new EventResource($event);
    }

    public function store(SaveEventRequest $request)
    {
        $event = $request->user()->events()->create($request->validated());   // owner = caller
        Log::info('event.created', ['user_id' => $request->user()->id, 'event_id' => $event->id]);

        return (new EventResource($event->refresh()))->response()->setStatusCode(201);
    }

    public function update(SaveEventRequest $request, Event $event)
    {
        $event->update($request->validated());
        Log::info('event.updated', ['user_id' => $request->user()->id, 'event_id' => $event->id]);

        return new EventResource($event);
    }

    public function destroy(Request $request, Event $event)
    {
        $event->delete();
        Log::info('event.deleted', ['user_id' => $request->user()->id, 'event_id' => $event->id]);

        return response()->noContent();
    }
}
