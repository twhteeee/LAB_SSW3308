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
        $search = trim((string) $request->query('search', ''));
        $category = $request->query('category');

        $events = Event::query()
            ->where('status', 'published')
            ->when($search !== '', function ($q) use ($search) {
                $escaped = addcslashes($search, '%_\\');          // treat % and _ literally
                $q->where('title', 'like', "%{$escaped}%");
            })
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
