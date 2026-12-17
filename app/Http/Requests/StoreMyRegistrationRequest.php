<?php

namespace App\Http\Requests;

use App\Models\Registration;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMyRegistrationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;   // role/ownership is enforced by the can:register,event route middleware
    }

    public function rules(): array
    {
        return ['attendance_mode' => ['required', Rule::in(array_keys(Registration::ATTENDANCE_MODES))]];
    }
}
