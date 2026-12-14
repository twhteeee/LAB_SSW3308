<?php

use App\Http\Controllers\EventController;
use App\Http\Controllers\Organizer\EventController as OrganizerEventController;
use App\Http\Controllers\Organizer\EventRegistrationController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\EventBrowseController;
use App\Http\Controllers\EventAvailabilityController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\EventController as ApiEventController;
use App\Http\Controllers\Api\EventRegistrationController as ApiEventRegistrationController;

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

Route::prefix('organizer')->name('organizer.')->group(function () {
    Route::resource('events', OrganizerEventController::class);

    Route::post('events/{event}/registrations', [EventRegistrationController::class, 'store'])
        ->name('events.registrations.store');
});

Route::get('/events/browse', EventBrowseController::class)->name('events.browse');

Route::get('/events/{event}/availability', EventAvailabilityController::class)
    ->whereNumber('event')->name('events.availability');

Route::view('/explorer', 'explorer')->name('explorer');

Route::prefix('api')->name('api.')->group(function () {
    Route::get('/events', [ApiEventController::class, 'index'])->name('events.index');
    Route::post('/events/{event}/registrations', [ApiEventRegistrationController::class, 'store'])
        ->whereNumber('event')->name('events.registrations.store');
});