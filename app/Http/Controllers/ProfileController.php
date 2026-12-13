<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        DB::transaction(function () use ($user, $validated) {
            $user->fill($validated);

            $identityChanged = $user->isDirty(['firstname', 'middlename', 'lastname', 'email']);

            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }

            $user->save();

            if ($user->student) {
                $student = $user->student;

                $student->update([
                    'firstname' => $user->firstname,
                    'middlename' => $user->middlename,
                    'lastname' => $user->lastname,
                    'email' => $user->email,
                ]);

                // A verified ID matches a specific name/email; changing those
                // details reopens verification instead of silently keeping it.
                if ($identityChanged) {
                    $student->resetVerificationForIdentityChange();
                }
            }
        });

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        // Administrator accounts are protected from deletion (same policy as
        // admin user management) so the library can't lose its last admin
        // through the profile page.
        if ($user->isAdmin()) {
            return Redirect::route('profile.edit')->withErrors([
                'password' => 'Administrator accounts cannot be deleted.',
            ], 'userDeletion');
        }

        if ($user->student && $user->student->transactions()->exists()) {
            return Redirect::route('profile.edit')->withErrors([
                'password' => 'Cannot delete account while library transaction records exist.',
            ], 'userDeletion');
        }

        $student = $user->student;

        Auth::logout();

        DB::transaction(function () use ($user, $student) {
            $student?->delete();
            $user->delete();
        });

        // Remove the private identity document after the database commit.
        $student?->deleteRegistrationDocument();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
