<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\JsonResponse;

class EventAvailabilityController extends Controller
{
    public function __invoke(Event $event): JsonResponse
    {
        // Drafts, cancelled and completed events behave as "not found" for the public.
        abort_unless($event->status === 'published', 404);

        return response()->json([
            'id' => $event->id,
            'title' => $event->title,
            'capacity' => $event->capacity,
            'seats_taken' => $event->seats_taken,
            'seats_left' => $event->seatsLeft(),
            'is_full' => $event->isFull(),
        ]);
    }
}
