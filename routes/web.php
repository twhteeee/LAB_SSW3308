<?php

use App\Http\Controllers\EventController;
use App\Http\Controllers\RegistrationController;
use Illuminate\Support\Facades\Route;

/*
Route::get is the method for HTTP
'/' is display to the homepage
EventController::class is the class
'index' is the function in Eventcontroller
->name('events.index') is the unique name for the route */
Route::get('/', [EventController::class, 'index'])->name('events.index');

// {event} is a dynamic parameter depending on users
Route::get('/events/{event}', [EventController::class, 'show'])
    ->whereNumber('event') // restrict event to number only
    ->name('events.show');

Route::post('/registrations', [RegistrationController::class, 'store'])
    ->name('registrations.store');
