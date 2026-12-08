<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * GET /explorer — the Blade page that hosts the Vue 3 event explorer.
 * Blade only supplies configuration (API base URL, CSRF token, categories,
 * who is logged in and the login URL);
 * Vue owns everything inside #event-explorer.
 */
class ExplorerController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('explorer', [
            'config' => [
                'apiBase' => url('/api/v1'), // Lab 7: the versioned API
                'csrfToken' => csrf_token(),
                'categories' => Event::CATEGORIES,
                // Only what the page needs to show "Registering as ..." (no email, no id).
                'user' => $request->user() ? ['name' => $request->user()->name, 'role' => $request->user()->role] : null,
                'loginUrl' => route('login'),
            ],
        ]);
    }
}
