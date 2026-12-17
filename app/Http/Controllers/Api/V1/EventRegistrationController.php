<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMyRegistrationRequest;
use App\Http\Resources\V1\RegistrationResource;
use App\Models\Event;
use App\Services\RegistrationService;
use Illuminate\Support\Str;

class EventRegistrationController extends Controller
{
    public function __construct(private readonly RegistrationService $registrations) {}

    public function index(Event $event)               // organizer owner lists attendees
    {
        return RegistrationResource::collection($event->registrations()->latest()->paginate(20));
    }

    public function store(StoreMyRegistrationRequest $request, Event $event)
    {
        $user = $request->user();

        // A student registers THEMSELVES: identity comes from the account, not from the request body
        $registration = $this->registrations->register($event, [
            'name' => $user->name,
            'email' => Str::lower($user->email),
            'attendance_mode' => $request->validated('attendance_mode'),
        ], $user);

        return (new RegistrationResource($registration))->response()->setStatusCode(201);
    }
}
