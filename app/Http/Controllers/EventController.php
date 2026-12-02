<?php

namespace App\Http\Controllers;

use App\Support\EventCatalog;
use App\Support\PreviousEventCatalog;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(): View
    {
        return view('events.index', [
            'events' => EventCatalog::all(),
            'previousEvents' => PreviousEventCatalog::all(),
        ]);
    }

    public function show(int $event): View
    {
        $found = EventCatalog::find($event);

        abort_if($found === null, 404);

        return view('events.show', ['event' => $found]);
    }
}
