<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\RegistrationRejected;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEventRegistrationRequest;
use App\Http\Resources\EventResource;
use App\Models\Event;
use App\Services\RegistrationService;

class EventRegistrationController extends Controller
{
    public function store(StoreEventRegistrationRequest $request, Event $event, RegistrationService $service)
    {
        try {
            $service->register($event->id, $request->safe()->only(['name', 'email', 'attendance_mode']));
        } catch (RegistrationRejected $e) {
            // Business rule failed (full, not open, duplicate race): same 422 shape as validation
            return response()->json([
                'message' => $e->getMessage(),
                'errors' => ['event' => [$e->getMessage()]],
            ], 422);
        }

        return response()->json([
            'message' => 'Registration successful.',
            'event' => (new EventResource($event->fresh()))->resolve(),   // updated seats
        ], 201);
    }
}
