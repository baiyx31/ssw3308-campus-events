<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRegistrationRequest;
use App\Support\EventCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    /**
     * POST /registrations — only reached when StoreRegistrationRequest passes.
     * Invalid input is redirected back automatically with old input + errors.
     * Lab 3 does not store anything; Lab 4 adds the database.
     */
    public function store(StoreRegistrationRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $request->session()->flash('registration', [
            'name' => $data['name'],
            'email' => $data['email'],
            'event' => EventCatalog::find((int) $data['event_id']),
            'attendance_mode' => $data['attendance_mode'],
        ]);

        return redirect()->route('registrations.confirmation');
    }

    /**
     * GET /registrations/confirmation — only shows data from a valid submit.
     * Opening it directly (no valid submit) sends the visitor home.
     */
    public function confirmation(): View|RedirectResponse
    {
        $registration = session('registration');

        if ($registration === null) {
            return redirect()->route('home');
        }

        return view('registrations.confirmation', ['registration' => $registration]);
    }
}
