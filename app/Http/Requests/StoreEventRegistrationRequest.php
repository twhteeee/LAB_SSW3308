<?php

namespace App\Http\Requests;

use App\Models\Registration;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreEventRegistrationRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('register', $this->route('event'));   // students only
    }

    protected function prepareForValidation(): void
    {
        // Students register THEMSELVES: identity comes from the account, never from the request body
        $this->merge([
            'name' => $this->user()->name,
            'email' => Str::lower($this->user()->email),
        ]);
    }

    public function rules(): array
    {
        $event = $this->route('event');        // already bound by route model binding

        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150',
                Rule::unique('registrations', 'email')->where('event_id', $event->id)],
            'attendance_mode' => ['required', Rule::in(array_keys(Registration::ATTENDANCE_MODES))],
            'terms' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return ['email.unique' => 'You are already registered for this event.'];
    }
}
