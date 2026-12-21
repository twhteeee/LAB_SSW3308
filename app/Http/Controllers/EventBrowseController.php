<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\Request;

class EventBrowseController extends Controller
{
    public function __invoke(Request $request)
    {
        $category = $request->query('category');

        $events = Event::query()
            ->where('status', 'published')
            ->titleContains($request->query('q'))
            ->when(in_array($category, Event::CATEGORIES, true),
                fn ($q) => $q->where('category', $category))
            ->when($request->query('availability') === 'available',
                fn ($q) => $q->whereColumn('seats_taken', '<', 'capacity'))
            ->orderBy('starts_at')
            ->get();

        return view('events.browse', [
            'events' => $events,
            'term' => is_string($request->query('q')) ? $request->query('q') : '',
            'categories' => Event::CATEGORIES,
        ]);
    }
}
