<?php

namespace App\Http\Controllers\Organizer;

use App\Exceptions\RegistrationRejected;
use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterAttendeeRequest;
use App\Models\Event;
use App\Services\RegistrationService;
use Illuminate\Http\RedirectResponse;

class EventRegistrationController extends Controller
{
    public function store(
        RegisterAttendeeRequest $request,
        Event $event,
        RegistrationService $registrations,
    ): RedirectResponse {
        try {
            $registrations->register($event->id, $request->validated());
        } catch (RegistrationRejected $e) {
            return back()->withInput()->withErrors(['registration' => $e->getMessage()]);
        }

        return back()->with('success', 'Registration saved.');
    }
}
