<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\RegistrationResource;
use Illuminate\Http\Request;

class MyRegistrationController extends Controller
{
    public function index(Request $request)
    {
        return RegistrationResource::collection(
            $request->user()->registrations()->with('event')->latest()->paginate(10)
        );
    }
}
