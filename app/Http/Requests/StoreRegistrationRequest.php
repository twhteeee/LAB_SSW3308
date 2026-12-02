<?php

namespace App\Http\Requests;

use App\Support\EventCatalog;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRegistrationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'event_id' => ['required', 'integer', Rule::in(array_keys(EventCatalog::all()))],
            'attendance_mode' => ['required', Rule::in(['in_person', 'online'])],
            'terms' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Please enter your name.',
            'name.max' => 'Your name cannot be longer than 100 characters.',
            'email.required' => 'Please enter your email address.',
            'email.email' => 'Please enter a valid email address.',
            'event_id.required' => 'Please choose an event.',
            'event_id.in' => 'Please choose an event from the list.',
            'attendance_mode.required' => 'Please choose in-person or online attendance.',
            'attendance_mode.in' => 'Please choose in-person or online attendance.',
            'terms.accepted' => 'You must accept the terms to make registration.',
        ];
    }
}
