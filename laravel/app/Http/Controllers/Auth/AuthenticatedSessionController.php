<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Session login/logout (Lab 7 Task 3). Same pattern as the Laravel
 * authentication docs: Auth::attempt, then regenerate the session; on
 * logout invalidate the session and make a new CSRF token.
 */
class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        if (! Auth::attempt($credentials)) {
            Log::notice('auth.login_failed'); // no email, no password in the log

            // Same text for "unknown email" and "wrong password".
            throw ValidationException::withMessages([
                'email' => 'These credentials do not match our records.',
            ]);
        }

        $request->session()->regenerate(); // new session ID after login (session fixation)

        Log::info('auth.login', ['user_id' => Auth::id()]);

        return redirect()->intended(route(Auth::user()->isOrganizer() ? 'organizer.events.index' : 'home'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $userId = Auth::id();

        Auth::guard('web')->logout();
        $request->session()->invalidate();      // old session is destroyed
        $request->session()->regenerateToken(); // and the CSRF token changes

        Log::info('auth.logout', ['user_id' => $userId]);

        return redirect()->route('home')->with('success', 'You are logged out.');
    }
}
