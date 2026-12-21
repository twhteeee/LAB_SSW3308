<?php

use App\Http\Controllers\Api\V1\EventController;
use App\Http\Controllers\Api\V1\EventRegistrationController;
use App\Http\Controllers\Api\V1\MyRegistrationController;
use App\Http\Controllers\Api\V1\RegistrationController;
use App\Models\Event;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    // Public
    Route::get('events', [EventController::class, 'index'])->name('events.index');
    Route::get('events/{event}', [EventController::class, 'show'])
        ->whereNumber('event')->name('events.show');

    // Authenticated: the policy named in can:... is enforced on the server
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('me/registrations', [MyRegistrationController::class, 'index'])->name('me.registrations');
        Route::get('registrations/{registration}', [RegistrationController::class, 'show'])
            ->whereNumber('registration')->middleware('can:view,registration')->name('registrations.show');

        Route::post('events', [EventController::class, 'store'])
            ->middleware('can:create,'.Event::class)->name('events.store');
        Route::put('events/{event}', [EventController::class, 'update'])
            ->whereNumber('event')->middleware('can:update,event')->name('events.update');
        Route::delete('events/{event}', [EventController::class, 'destroy'])
            ->whereNumber('event')->middleware('can:delete,event')->name('events.destroy');

        Route::get('events/{event}/registrations', [EventRegistrationController::class, 'index'])
            ->whereNumber('event')->middleware('can:viewRegistrations,event')->name('events.registrations.index');
        Route::post('events/{event}/registrations', [EventRegistrationController::class, 'store'])
            ->whereNumber('event')->middleware(['throttle:registrations', 'can:register,event'])
            ->name('events.registrations.store');
    });
});
