<?php

namespace App\Http\Requests;

use App\Models\Registration;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RegisterAttendeeRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('update', $this->route('event'));   // owner only
    }

    protected function prepareForValidation(): void
    {
        if (is_string($email = $this->input('email'))) {      // email[]=x must be a 422, not a crash
            $this->merge(['email' => Str::lower($email)]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => [
                'bail', 'required', 'string', 'email', 'max:255',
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
