<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Blade page "My registrations" for students (route has auth + can:viewOwn).
 */
class MyRegistrationsController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('my.registrations', [
            'registrations' => $request->user()->registrations()->with('event')->latest()->paginate(10),
        ]);
    }
}
