<?php

namespace App\Exceptions;

use RuntimeException;

class RegistrationRejected extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $reason,
        public readonly int $status = 409,
    ) {
        parent::__construct($message);
    }

    public static function notOpen(): self
    {
        return new self('Registration is not open for this event.', 'event_not_open');
    }

    public static function full(): self
    {
        return new self('This event is full.', 'event_full');
    }

    public static function duplicate(): self
    {
        return new self('This email is already registered for this event.', 'already_registered');
    }
}
