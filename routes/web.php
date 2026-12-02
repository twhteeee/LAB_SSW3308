<?php
use App\HTTP\Controllers\EventController;
use App\HTTP\Controllers\RegistrationController;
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
    ->whereNumber('events') //restrict event to number only
    ->name('events.show');

Route::post('/registrations', [RegistrationController::class, 'store'])
    ->name('registrations.store');