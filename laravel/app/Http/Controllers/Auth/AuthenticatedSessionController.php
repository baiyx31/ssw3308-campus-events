<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * Session login/logout (Lab 7 Task 3). Same pattern as the Laravel
 * authentication docs: Auth::attempt, then regenerate the session; on
 * logout invalidate the session and make a new CSRF token.
 * Lab 8: validation and throttling moved into LoginRequest.
 */
class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate(); // Lab 8: validation + throttling + same error text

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
