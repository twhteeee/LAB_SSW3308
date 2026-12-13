<?php

namespace App\Http\Requests;

use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;   // the generated default is false, which would give a 403
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'title' => trim((string) $this->input('title')),
            'venue' => trim((string) $this->input('venue')),
        ]);
    }

    public function rules(): array
    {
        $event = $this->route('event');                    // null when creating
        $minCapacity = max(1, $event?->seats_taken ?? 1);  // never below seats already taken

        return [
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:5000'],
            'starts_at' => $event ? ['required', 'date'] : ['required', 'date', 'after:now'],
            'venue' => ['required', 'string', 'max:150'],
            'capacity' => ['required', 'integer', "min:{$minCapacity}", 'max:100000'],
            'status' => ['required', Rule::in(Event::STATUSES)],
            'category' => ['required', Rule::in(Event::CATEGORIES)],
        ];
    }

    public function messages(): array
    {
        return [
            'capacity.min' => 'Capacity cannot be lower than the seats already taken.',
            'starts_at.after' => 'A new event must start in the future.',
        ];
    }
}
