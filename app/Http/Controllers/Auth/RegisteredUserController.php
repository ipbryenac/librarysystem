<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules;
use Illuminate\View\View;
use Throwable;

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
        // Store emails lowercase (as the admin controllers do) so login,
        // which also normalizes to lowercase, always matches.
        if (is_string($request->input('email'))) {
            $request->merge(['email' => strtolower($request->input('email'))]);
        }

        $validated = $request->validate([
            'student_id' => ['required', 'string', 'max:255', 'unique:users,student_id', 'unique:students,student_id'],
            'firstname' => ['required', 'string', 'max:255'],
            'middlename' => ['nullable', 'string', 'max:255'],
            'lastname' => ['required', 'string', 'max:255'],
            'course' => ['nullable', 'string', 'max:255'],
            'year_level' => ['nullable', 'integer', 'min:1', 'max:6'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class, 'unique:students,email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            // A school ID / registration document is required for identity
            // review. The browser scanner posts the captured frame here as a
            // normal JPEG file, so the server only ever sees a standard upload.
            'document' => [
                'required',
                'file',
                'mimetypes:image/jpeg,image/png,image/webp,application/pdf',
                'max:5120',
            ],
        ]);

        $document = $request->file('document');
        $documentPath = $document->store('registration-documents', 'local');

        try {
            $user = DB::transaction(function () use ($validated, $document, $documentPath) {
                $user = User::create([
                    'student_id' => $validated['student_id'],
                    'firstname' => $validated['firstname'],
                    'middlename' => $validated['middlename'] ?? null,
                    'lastname' => $validated['lastname'],
                    'course' => $validated['course'] ?? null,
                    'year_level' => $validated['year_level'] ?? null,
                    'role' => 'student',
                    'email' => $validated['email'],
                    'password' => Hash::make($validated['password']),
                ]);

                Student::create([
                    'user_id' => $user->id,
                    'student_id' => $validated['student_id'],
                    'firstname' => $validated['firstname'],
                    'middlename' => $validated['middlename'] ?? null,
                    'lastname' => $validated['lastname'],
                    'email' => $validated['email'],
                    'course' => $validated['course'] ?? null,
                    'year_level' => $validated['year_level'] ?? null,
                    'document_path' => $documentPath,
                    'document_name' => basename($document->getClientOriginalName()),
                    'document_mime' => $document->getMimeType(),
                    'document_size' => $document->getSize(),
                    // A librarian must compare the document with the student
                    // record before the account is marked verified.
                    'verification_status' => 'pending',
                ]);

                return $user;
            });
        } catch (Throwable $e) {
            // Never leave an orphaned identity document behind if the DB
            // transaction fails after the file was written.
            Storage::disk('local')->delete($documentPath);

            throw $e;
        }

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('student.dashboard', absolute: false));
    }
}
