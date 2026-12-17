<?php

use App\Http\Controllers\Api\EventController as ApiEventController;
use App\Http\Controllers\Api\EventRegistrationController as ApiEventRegistrationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\EventAvailabilityController;
use App\Http\Controllers\EventBrowseController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\Organizer\EventController as OrganizerEventController;
use App\Http\Controllers\Organizer\EventRegistrationController;
use App\Http\Controllers\RegistrationController;
use App\Models\Event;
use Illuminate\Support\Facades\Route;

/*
Route::get is the method for HTTP
'/' is display to the homepage
EventController::class is the class
'index' is the function in Eventcontroller
->name('event.index') is the unique name for the route */
Route::get('/', [EventController::class, 'index'])->name('events.index');

// {events} is a dynamic parameter depending on users
Route::get('/events/{events}', [EventController::class, 'show'])
    ->whereNumber('events') // restrict event to number only
    ->name('events.show');

Route::post('/registrations', [RegistrationController::class, 'store'])
    ->name('registrations.store');

// Login required, and EventPolicy is enforced per action: hiding a button is not protection
Route::prefix('organizer')->name('organizer.')->middleware('auth')->group(function () {
    Route::resource('events', OrganizerEventController::class)
        ->middlewareFor(['index', 'create', 'store'], 'can:create,'.Event::class)
        ->middlewareFor('show', 'can:viewRegistrations,event')
        ->middlewareFor(['edit', 'update'], 'can:update,event')
        ->middlewareFor('destroy', 'can:delete,event');

    Route::post('events/{event}/registrations', [EventRegistrationController::class, 'store'])
        ->middleware('can:update,event')
        ->name('events.registrations.store');
});

Route::get('/events/browse', EventBrowseController::class)->name('events.browse');

Route::get('/events/{event}/availability', EventAvailabilityController::class)
    ->whereNumber('event')->name('events.availability');

Route::view('/explorer', 'explorer')->name('explorer');

Route::prefix('api')->name('api.')->group(function () {
    Route::get('/events', [ApiEventController::class, 'index'])->name('events.index');
    Route::post('/events/{event}/registrations', [ApiEventRegistrationController::class, 'store'])
        ->whereNumber('event')
        ->middleware(['auth', 'can:register,event'])     // students only, for themselves
        ->name('events.registrations.store');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])
        ->middleware('throttle:5,1')->name('login.store');      // 5 attempts per minute
});

Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');
