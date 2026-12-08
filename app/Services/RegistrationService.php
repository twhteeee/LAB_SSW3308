<?php

namespace App\Services;

use App\Exceptions\RegistrationRejected;
use App\Models\Event;
use App\Models\Registration;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class RegistrationService
{
    /**
     * @param  array{name: string, email: string, attendance_mode: string}  $data
     */
    public function register(int $eventId, array $data): Registration
    {
        try {
            return DB::transaction(function () use ($eventId, $data) {
                // Lock this event row until the transaction ends, so two requests
                // cannot both take the last seat.
                $event = Event::query()->lockForUpdate()->findOrFail($eventId);

                if ($event->status !== 'published') {
                    throw new RegistrationRejected('This event is not open for registration.');
                }

                if ($event->seats_taken >= $event->capacity) {
                    throw new RegistrationRejected('This event is full.');
                }

                if ($event->registrations()->where('email', $data['email'])->exists()) {
                    throw new RegistrationRejected('This email is already registered for this event.');
                }

                // Operation 1: take a seat
                $event->increment('seats_taken');

                // Operation 2: create the registration
                return $event->registrations()->create($data);
            });
        } catch (UniqueConstraintViolationException) {
            // The unique (event_id, email) index caught a race the check above missed.
            throw new RegistrationRejected('This email is already registered for this event.');
        }
    }
}
