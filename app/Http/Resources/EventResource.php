<?php

namespace App\Http\Resources;

// define what the event looks like in JSON
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EventResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'category' => $this->category,
            'venue' => $this->venue,
            'starts_at' => $this->starts_at->toIso8601String(),
            'starts_at_label' => $this->starts_at->format('d M Y, g:i A'),
            'capacity' => $this->capacity,
            'seats_taken' => $this->seats_taken,
            'seats_left' => $this->seatsLeft(),
            'is_full' => $this->isFull(),
        ];
    }
}
