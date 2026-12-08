<?php

use App\Http\Controllers\AvailabilityController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\ExplorerApiController;
use App\Http\Controllers\ExplorerController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\RegistrationController;
use Illuminate\Support\Facades\Route;

// Public pages (students)
Route::get('/', [PortalController::class, 'home'])->name('home');

Route::get('/events/{event}', [PortalController::class, 'show'])
    ->whereNumber('event')
    ->name('events.show');

// JSON: remaining seats for one event (used by JavaScript, Lab 5)
Route::get('/events/{event}/availability', AvailabilityController::class)
    ->whereNumber('event')
    ->name('events.availability');

Route::post('/registrations', [RegistrationController::class, 'store'])
    ->name('registrations.store');

Route::get('/registrations/confirmation', [RegistrationController::class, 'confirmation'])
    ->name('registrations.confirmation');

// Lab 6: Vue 3 event explorer (Blade page + JSON endpoints in the web group,
// so the session and CSRF protection apply to the POST)
Route::get('/explorer', ExplorerController::class)->name('explorer');
Route::get('/explorer/api/events', [ExplorerApiController::class, 'index'])->name('explorer.api.events');
Route::post('/explorer/api/registrations', [ExplorerApiController::class, 'store'])->name('explorer.api.registrations');

// Organizer CRUD (accounts and authorization are added in Lab 7)
Route::prefix('organizer')->name('organizer.')->group(function () {
    Route::get('events/{event}/delete', [EventController::class, 'confirmDelete'])
        ->whereNumber('event')
        ->name('events.delete');

    Route::resource('events', EventController::class)->whereNumber('event');
});
