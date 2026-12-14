<?php

namespace App\Http\Requests;

use App\Models\Registration;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreEventRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => Str::lower(trim((string) $this->input('email')))]);
    }

    public function rules(): array
    {
        $event = $this->route('event');        // already bound by route model binding

        return [
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'email' => ['required', 'email', 'max:150',
                Rule::unique('registrations', 'email')->where('event_id', $event->id)],
            'attendance_mode' => ['required', Rule::in(array_keys(Registration::ATTENDANCE_MODES))],
            'terms' => ['accepted'],
        ];
    }
}
