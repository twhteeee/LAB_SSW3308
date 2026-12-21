<?php

namespace App\Http\Requests;

use App\Models\Registration;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreMyRegistrationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): Response
    {
        return Gate::inspect('register', $this->route('event'));   // students only
    }

    public function rules(): array
    {
        return ['attendance_mode' => ['required', Rule::in(array_keys(Registration::ATTENDANCE_MODES))]];
    }
}
