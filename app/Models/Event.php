<?php

namespace App\Models;

use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory;

    public const STATUSES = ['draft', 'published', 'cancelled', 'completed'];

    public const CATEGORIES = ['Technology', 'Sports', 'Cultural', 'Academic', 'Social', 'Festival'];

    // seats_taken is deliberately NOT fillable: only RegistrationService changes it.
    protected $fillable = ['title', 'description', 'starts_at', 'venue', 'capacity', 'status', 'category'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'capacity' => 'integer',
            'seats_taken' => 'integer',
        ];
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    /** Search titles safely: ignores non-text input (?q[]=x), caps the length, takes % and _ literally. */
    public function scopeTitleContains(Builder $query, mixed $term): void
    {
        $term = is_string($term) ? mb_substr(trim($term), 0, 100) : '';

        if ($term !== '') {
            $query->where('title', 'like', '%'.addcslashes($term, '%_\\').'%');
        }
    }

    public function seatsLeft(): int
    {
        return max(0, $this->capacity - $this->seats_taken);
    }

    public function isFull(): bool
    {
        return $this->seatsLeft() === 0;
    }

    public function badgeColour(): string
    {
        return match ($this->status) {
            'published' => 'success',
            'cancelled' => 'danger',
            'completed' => 'dark',
            default => 'secondary',
        };
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
