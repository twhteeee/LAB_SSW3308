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
            'terms' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'event_id.in' => 'Please choose an event from the list.',
            'terms.accepted' => 'You must accept the terms to make registration.',
        ];
    }
}
