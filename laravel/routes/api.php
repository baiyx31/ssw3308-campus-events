<?php

use App\Http\Controllers\Api\V1\EventController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\RegistrationController;
use App\Models\Event;
use App\Models\Registration;
use Illuminate\Support\Facades\Route;

/*
| Versioned JSON API (Lab 7). Every route is under /api/v1.
| Sanctum's SPA mode (statefulApi in bootstrap/app.php) lets the Vue explorer use
| the normal login session + CSRF token. Every protected route has auth:sanctum
| and a "can:" policy check, so a direct request is denied even if the
| button is hidden in the page.
*/
Route::prefix('v1')->name('api.v1.')->group(function () {
    // Public
    Route::get('events', [EventController::class, 'index'])->name('events.index');
    Route::get('events/{event}', [EventController::class, 'show'])
        ->whereNumber('event')->middleware('can:view,event')->name('events.show');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('me', MeController::class)->name('me');

        // Organizers: only their own events
        Route::get('me/events', [EventController::class, 'mine'])
            ->middleware('can:manage,'.Event::class)->name('me.events');
        Route::post('events', [EventController::class, 'store'])
            ->middleware('can:create,'.Event::class)->name('events.store');
        Route::patch('events/{event}', [EventController::class, 'update'])
            ->whereNumber('event')->middleware('can:update,event')->name('events.update');
        Route::delete('events/{event}', [EventController::class, 'destroy'])
            ->whereNumber('event')->middleware('can:delete,event')->name('events.destroy');
        Route::get('events/{event}/registrations', [EventController::class, 'registrations'])
            ->whereNumber('event')->middleware('can:viewRegistrations,event')->name('events.registrations.index');

        // Students: register themselves, see and cancel their own registrations
        Route::post('events/{event}/registrations', [RegistrationController::class, 'store'])
            ->whereNumber('event')->middleware(['can:view,event', 'can:create,'.Registration::class])->name('events.registrations.store');
        Route::get('me/registrations', [RegistrationController::class, 'mine'])
            ->middleware('can:viewOwn,'.Registration::class)->name('me.registrations');
        Route::get('registrations/{registration}', [RegistrationController::class, 'show'])
            ->whereNumber('registration')->middleware('can:view,registration')->name('registrations.show');
        Route::delete('registrations/{registration}', [RegistrationController::class, 'destroy'])
            ->whereNumber('registration')->middleware('can:delete,registration')->name('registrations.destroy');
    });
});
