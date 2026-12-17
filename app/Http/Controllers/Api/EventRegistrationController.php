<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\RegistrationRejected;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEventRegistrationRequest;
use App\Http\Resources\EventResource;
use App\Models\Event;
use App\Services\RegistrationService;
use Illuminate\Validation\ValidationException;

class EventRegistrationController extends Controller
{
    public function __construct(private readonly RegistrationService $registrations) {}

    public function store(StoreEventRegistrationRequest $request, Event $event)
    {
        try {
            $this->registrations->register($event, $request->safe()->except('terms'), $request->user());
        } catch (RegistrationRejected $e) {
            // JSON 422 keyed by the field the client should highlight
            $field = $e->reason === 'already_registered' ? 'email' : 'event';
            throw ValidationException::withMessages([$field => $e->getMessage()]);
        }

        return response()->json([
            'message' => 'Registration successful.',
            'event' => (new EventResource($event->fresh()))->resolve(),   // updated seats
        ], 201);
    }
}
