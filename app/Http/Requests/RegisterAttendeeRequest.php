<?php

namespace App\Http\Requests;

use App\Models\Registration;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RegisterAttendeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'email' => Str::lower(trim((string) $this->input('email'))),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => [
                'required', 'email', 'max:255',
                Rule::unique('registrations', 'email')->where('event_id', $this->route('event')->id),
            ],
            'attendance_mode' => ['required', Rule::in(array_keys(Registration::ATTENDANCE_MODES))],
        ];
    }

    public function messages(): array
    {
        return ['email.unique' => 'This email is already registered for this event.'];
    }
}
