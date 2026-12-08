<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\View\View;

/**
 * GET /explorer — the Blade page that hosts the Vue 3 event explorer.
 * Blade only supplies configuration (API base URL, CSRF token, categories);
 * Vue owns everything inside #event-explorer.
 */
class ExplorerController extends Controller
{
    public function __invoke(): View
    {
        return view('explorer', [
            'config' => [
                'apiBase' => url('/explorer/api'),
                'csrfToken' => csrf_token(),
                'categories' => Event::CATEGORIES,
            ],
        ]);
    }
}
