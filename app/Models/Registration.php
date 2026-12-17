<?php

namespace App\Models;

use Database\Factories\RegistrationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Registration extends Model
{
    /** @use HasFactory<RegistrationFactory> */
    use HasFactory;

    // event_id is set through the relationship ($event->registrations()->create(...)),
    // so it is not mass-assignable from a request.
    protected $fillable = ['name', 'email', 'attendance_mode'];

    /** Allowed attendance modes: stored value => label shown to users. */
    public const ATTENDANCE_MODES = [
        'in_person' => 'In person',
        'online' => 'Online',
    ];

    public function attendanceModeLabel(): string
    {
        return self::ATTENDANCE_MODES[$this->attendance_mode] ?? 'In person';
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
