<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class SettingsController extends Controller
{
    /**
     * Appearance settings are personal and stored in the browser, so the
     * same page serves admins and students. The only difference is the
     * surrounding panel (leather sidebar vs. reader navigation).
     */
    public function edit(Request $request)
    {
        return view($request->user()->isAdmin() ? 'settings.admin' : 'settings.student');
    }
}
