<?php

namespace App\Http\Resources\V1;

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
            'status' => $this->status,
            'starts_at' => $this->starts_at?->toIso8601String(),
            'capacity' => $this->capacity,
            'seats_taken' => $this->seats_taken,
            'seats_left' => $this->seatsLeft(),
            'is_full' => $this->isFull(),
            'created_at' => $this->created_at?->toIso8601String(),
            'links' => ['self' => route('api.v1.events.show', $this->id)],
        ];
    }
}
