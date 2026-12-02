<?php

namespace App\Http\Controllers;

use App\Exceptions\RegistrationRejected;
use App\Http\Requests\StoreRegistrationRequest;
use App\Models\Registration;
use App\Services\RegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    public function store(StoreRegistrationRequest $request, RegistrationService $service): RedirectResponse
    {
        $data = $request->validated();

        try {
            $registration = $service->register((int) $data['event_id'], [
                'name' => $data['name'],
                'email' => $data['email'],
                'attendance_mode' => $data['attendance_mode'],
                // Needs only make sense for people attending in person.
                'accessibility_needs' => $data['attendance_mode'] === 'in_person'
                    ? ($data['accessibility_needs'] ?? null)
                    : null,
            ]);
        } catch (RegistrationRejected $e) {
            return back()->withInput()->withErrors(['event_id' => $e->getMessage()]);
        }

        return redirect()->route('registrations.confirmation')
            ->with('registration_id', $registration->id);
    }

    public function confirmation(): View|RedirectResponse
    {
        $id = session('registration_id');
        $registration = $id ? Registration::with('event')->find($id) : null;

        if ($registration === null) {
            return redirect()->route('home');
        }

        return view('registrations.confirmation', ['registration' => $registration]);
    }
}
