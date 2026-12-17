<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveEventRequest;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(Event::STATUSES)],
        ]);

        $events = $request->user()->events()       // only events this organizer owns
            ->when($filters['q'] ?? null, fn ($query, $q) => $query->where('title', 'like', '%'.addcslashes($q, '%_\\').'%'))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->orderBy('starts_at')
            ->paginate(10)
            ->withQueryString();       // page links keep ?q= and ?status=

        return view('events.organizer.index', [
            'events' => $events,
            'statuses' => Event::STATUSES,
        ]);
    }

    public function create(): View
    {
        return view('events.organizer.create', [
            'event' => new Event(['status' => 'draft']),
            'statuses' => Event::STATUSES,
        ]);
    }

    public function store(SaveEventRequest $request): RedirectResponse
    {
        $event = $request->user()->events()->create($request->validated());   // owner = caller
        Log::info('event.created', ['user_id' => $request->user()->id, 'event_id' => $event->id]);

        return redirect()->route('organizer.events.show', $event)
            ->with('success', 'Event created.');
    }

    public function show(Event $event): View
    {
        $event->load(['registrations' => fn ($query) => $query->latest()]);

        return view('events.organizer.show', ['event' => $event]);
    }

    public function edit(Event $event): View
    {
        return view('events.organizer.edit', [
            'event' => $event,
            'statuses' => Event::STATUSES,
        ]);
    }

    public function update(SaveEventRequest $request, Event $event): RedirectResponse
    {
        $event->update($request->validated());
        Log::info('event.updated', ['user_id' => $request->user()->id, 'event_id' => $event->id]);

        return redirect()->route('organizer.events.show', $event)
            ->with('success', 'Event updated.');
    }

    public function destroy(Request $request, Event $event): RedirectResponse
    {
        $removed = $event->registrations()->count();
        $event->delete();
        Log::info('event.deleted', ['user_id' => $request->user()->id, 'event_id' => $event->id]);

        return redirect()->route('organizer.events.index')
            ->with('success', "Event deleted together with {$removed} registration(s).");
    }
}
