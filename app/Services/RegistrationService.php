<?php

namespace App\Services;

use App\Exceptions\RegistrationRejected;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RegistrationService
{
    /**
     * @param  array{name: string, email: string, attendance_mode: string}  $data
     */
    public function register(Event|int $event, array $data, ?User $user = null): Registration
    {
        $eventId = $event instanceof Event ? $event->getKey() : $event;

        try {
            $registration = DB::transaction(function () use ($eventId, $data, $user) {
                // Lock the row: two simultaneous requests cannot both take the last seat
                $locked = Event::query()->whereKey($eventId)->lockForUpdate()->firstOrFail();

                if ($locked->status !== 'published') {
                    throw RegistrationRejected::notOpen();
                }
                if ($locked->isFull()) {
                    throw RegistrationRejected::full();
                }
                if ($locked->registrations()->where('email', $data['email'])->exists()) {
                    throw RegistrationRejected::duplicate();
                }

                $locked->increment('seats_taken');

                $registration = $locked->registrations()->make($data);
                $registration->user_id = $user?->id;     // set explicitly, never from request data
                $registration->save();

                return $registration;
            });
        } catch (RegistrationRejected|UniqueConstraintViolationException $e) {
            // the unique(event_id,email) index wins a race between two identical requests
            $rejected = $e instanceof RegistrationRejected ? $e : RegistrationRejected::duplicate();

            Log::notice('registration.rejected', [
                'user_id' => Auth::id(),
                'event_id' => $eventId,
                'reason' => $rejected->reason,
            ]);

            throw $rejected;
        }

        Log::info('registration.created', [
            'user_id' => Auth::id(),                  // who did it (an organizer may add an attendee)
            'event_id' => $eventId,
            'registration_id' => $registration->id,
        ]);

        return $registration;
    }
}
