<?php

namespace App\Http\Requests;

use App\Models\Event;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SaveEventRequest extends FormRequest
{
    // Second check behind the can: route middleware, so a route that forgets it is still safe
    public function authorize(): Response
    {
        $event = $this->route('event');

        return $event ? Gate::inspect('update', $event) : Gate::inspect('create', Event::class);
    }

    public function rules(): array
    {
        $event = $this->route('event');                    // null when creating
        $minCapacity = max(1, $event?->seats_taken ?? 1);  // never below seats already taken

        return [
            'title' => ['bail', 'required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:5000'],
            'starts_at' => ['bail', 'required', 'string', 'date', $event ? 'after:2000-01-01' : 'after:now', 'before:+5 years'],
            'venue' => ['bail', 'required', 'string', 'max:150'],
            'capacity' => ['required', 'integer', "min:{$minCapacity}", 'max:100000'],
            'status' => ['required', Rule::in(Event::STATUSES)],
            'category' => ['required', Rule::in(Event::CATEGORIES)],
        ];
    }

    public function messages(): array
    {
        return [
            'capacity.min' => 'Capacity cannot be lower than the seats already taken.',
            'starts_at.after' => $this->route('event')
                ? 'The start date is too far in the past.'
                : 'A new event must start in the future.',
            'starts_at.before' => 'The start date must be within the next 5 years.',
        ];
    }
}
