<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\AvailabilityController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\ExplorerController;
use App\Http\Controllers\MyRegistrationsController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\RegistrationController;
use App\Models\Event;
use App\Models\Registration;
use Illuminate\Support\Facades\Route;

// Public pages
Route::get('/', [PortalController::class, 'home'])->name('home');

Route::get('/events/{event}', [PortalController::class, 'show'])
    ->whereNumber('event')
    ->name('events.show');

// JSON: remaining seats for one event (used by JavaScript, Lab 5)
Route::get('/events/{event}/availability', AvailabilityController::class)
    ->whereNumber('event')
    ->name('events.availability');

// Lab 6/7: Vue 3 event explorer. Blade gives only configuration; data comes from /api/v1.
Route::get('/explorer', ExplorerController::class)->name('explorer');

// Lab 7: session login / logout
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:login') // Lab 8: also a per-IP limit (AppServiceProvider)
        ->name('login.store');
});
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// Lab 7: students register themselves (Blade form, works without JavaScript)
Route::middleware('auth')->group(function () {
    Route::post('/registrations', [RegistrationController::class, 'store'])
        ->middleware('can:create,'.Registration::class)
        ->name('registrations.store');

    Route::get('/registrations/confirmation', [RegistrationController::class, 'confirmation'])
        ->name('registrations.confirmation');

    Route::get('/my/registrations', MyRegistrationsController::class)
        ->middleware('can:viewOwn,'.Registration::class)
        ->name('my.registrations');
});

// Lab 7: organizer CRUD, only for organizers and only for events they own (EventPolicy)
Route::prefix('organizer')->name('organizer.')->middleware(['auth', 'can:manage,'.Event::class])->group(function () {
    Route::get('events', [EventController::class, 'index'])->name('events.index');
    Route::get('events/create', [EventController::class, 'create'])->middleware('can:create,'.Event::class)->name('events.create');
    Route::post('events', [EventController::class, 'store'])->middleware('can:create,'.Event::class)->name('events.store');

    Route::middleware('can:update,event')->group(function () {
        Route::get('events/{event}', [EventController::class, 'show'])->whereNumber('event')->name('events.show');
        Route::get('events/{event}/edit', [EventController::class, 'edit'])->whereNumber('event')->name('events.edit');
        Route::put('events/{event}', [EventController::class, 'update'])->whereNumber('event')->name('events.update');
        Route::get('events/{event}/delete', [EventController::class, 'confirmDelete'])->whereNumber('event')->name('events.delete');
    });
    Route::delete('events/{event}', [EventController::class, 'destroy'])
        ->whereNumber('event')->middleware('can:delete,event')->name('events.destroy');
});
