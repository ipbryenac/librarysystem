<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            // Validation rules remain the same
            'student_id' => ['required', 'string', 'max:255', 'unique:users,student_id'],
            'firstname' => ['required', 'string', 'max:255'],
            'middlename' => ['nullable', 'string', 'max:255'],
            'lastname' => ['required', 'string', 'max:255'],
            'course' => ['nullable', 'string', 'max:255'],
            'year_level' => ['nullable', 'integer', 'min:1', 'max:6'], // Corrected max year level
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:' . User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);
        
        // --- 1. Determine the Role based on the Email Domain ---
        $email = $request->email;
        $domain = substr($email, strpos($email, '@') + 1);

        if ($domain === 'icloud.com' || $domain === 'gmail.com') {
            $role = 'admin'; // Specific domain for admins
        } elseif ($domain === 'usm.edu.ph') {
            $role = 'student'; 
        } else {
            $role = 'guest'; // Default role
        }

        // 2. Create the User with the Determined Role
        $user = User::create([
            'student_id' => $request->student_id,
            'firstname' => $request->firstname,
            'middlename' => $request->middlename,
            'lastname' => $request->lastname,
            'course' => $request->course,
            'year_level' => $request->year_level,
            
            'role' => $role, // Inject the determined role here
            
            'email' => $email,
            'password' => Hash::make($request->password),
        ]);
        
        // 3. Complete Registration and Redirect
        event(new Registered($user));
        Auth::login($user);

        // Redirect based on the assigned role
        if ($user->role === 'admin') {
            return redirect(route('dashboard', absolute: false));
        } else {
            return redirect(route('student.dashboard', absolute: false));
        }
    }
}