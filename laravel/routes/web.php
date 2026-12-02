<?php

use App\Http\Controllers\EventController;
use App\Http\Controllers\RegistrationController;
use Illuminate\Support\Facades\Route;

// Every route is named and handled by a controller (no logic in closures).
Route::get('/', [EventController::class, 'index'])->name('home');

Route::get('/events/{event}', [EventController::class, 'show'])
    ->whereNumber('event')
    ->name('events.show');

Route::post('/registrations', [RegistrationController::class, 'store'])
    ->name('registrations.store');

Route::get('/registrations/confirmation', [RegistrationController::class, 'confirmation'])
    ->name('registrations.confirmation');
