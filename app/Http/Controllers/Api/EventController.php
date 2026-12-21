<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\EventResource;
use App\Models\Event;
use App\Models\Registration;
use Illuminate\Http\Request;

class EventController extends Controller
{
    public function index(Request $request)
    {
        $category = $request->query('category');

        $events = Event::query()
            ->where('status', 'published')
            ->titleContains($request->query('search'))
            ->when(in_array($category, Event::CATEGORIES, true),
                fn ($q) => $q->where('category', $category))
            ->when($request->query('availability') === 'available',
                fn ($q) => $q->whereColumn('seats_taken', '<', 'capacity'))
            ->orderBy('starts_at')
            ->orderBy('id')
            ->paginate(6)
            ->withQueryString();

        return EventResource::collection($events)->additional([
            'categories' => Event::CATEGORIES,
            'attendance_modes' => Registration::ATTENDANCE_MODES,
        ]);
    }
}
