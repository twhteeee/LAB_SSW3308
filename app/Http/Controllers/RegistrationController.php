<?php

namespace App\Http\Controllers;

use App\HTTP\Requests\StoreRegistrationRequest;
use App\Support\EventCatalog;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    public function store(StoreRegistrationRequest $request): View
    {
        $data = $request->validated();

        return view('events.registered', [
            'registration' => $data,
            'event' => EventCatalog::find((int) $data['event_id']),
        ]);
    }
}
