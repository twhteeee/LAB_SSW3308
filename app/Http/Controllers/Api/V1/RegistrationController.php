<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\RegistrationResource;
use App\Models\Registration;

class RegistrationController extends Controller
{
    public function show(Registration $registration)
    {
        return new RegistrationResource($registration->load('event'));
    }
}
