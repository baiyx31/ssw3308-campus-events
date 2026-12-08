<?php

namespace App\Http\Controllers;

use App\Exceptions\RegistrationRejected;
use App\Http\Requests\StoreRegistrationRequest;
use App\Services\RegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Blade registration form. Only HTTP work here: the rules (open event,
 * duplicate, capacity, needs only in person) are in RegistrationService.
 */
class RegistrationController extends Controller
{
    public function __construct(private readonly RegistrationService $registrations) {}

    public function store(StoreRegistrationRequest $request): RedirectResponse
    {
        $data = $request->validated();

        try {
            $registration = $this->registrations->register((int) $data['event_id'], $request->user(), $data);
        } catch (RegistrationRejected $e) {
            return back()->withInput()->withErrors(['event_id' => $e->getMessage()]);
        }

        return redirect()->route('registrations.confirmation')
            ->with('registration_id', $registration->id);
    }

    public function confirmation(Request $request): View|RedirectResponse
    {
        $id = session('registration_id');
        // Only the student's own registration can be shown here.
        $registration = $id ? $request->user()->registrations()->with('event')->find($id) : null;

        if ($registration === null) {
            return redirect()->route('home');
        }

        return view('registrations.confirmation', ['registration' => $registration]);
    }
}
