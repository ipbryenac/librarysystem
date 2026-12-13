<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));

        $students = Student::withCount([
            'transactions',
            'transactions as active_transactions_count' => function ($query) {
                $query->whereNull('return_date');
            },
        ])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('student_id', 'like', "%{$search}%")
                        ->orWhere('firstname', 'like', "%{$search}%")
                        ->orWhere('lastname', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('course', 'like', "%{$search}%");
                });
            })
            ->latest('id')
            ->get();

        return view('admin.student.index', compact('students', 'search'));
    }

    /**
     * Registration review: compare the uploaded school ID with the profile
     * before the account is marked verified.
     */
    public function verification(Student $student)
    {
        return view('admin.student.verify', compact('student'));
    }

    /**
     * Stream the private registration document. Images open inline; PDFs are
     * forced downloads so active content can never run in the admin panel.
     */
    public function document(Student $student)
    {
        abort_unless($student->hasRegistrationDocument(), 404);

        $disk = Storage::disk('local');

        abort_unless($disk->exists($student->document_path), 404);

        $path = $disk->path($student->document_path);
        $name = $student->document_name ?: basename($student->document_path);
        $mime = $student->document_mime ?: $disk->mimeType($student->document_path);
        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ];

        if ($student->isDocumentImage()) {
            return response()->file($path, $headers + ['Content-Type' => $mime]);
        }

        return response()->download($path, $name, $headers + ['Content-Type' => $mime]);
    }

    /**
     * Approve or reject the uploaded document. Verification is recorded with
     * the reviewing administrator and an optional note.
     */
    public function verify(Request $request, Student $student)
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:verified,rejected'],
            'note' => ['nullable', 'string', 'max:500', 'required_if:decision,rejected'],
        ]);

        $student->update([
            'verification_status' => $validated['decision'],
            'verified_at' => $validated['decision'] === 'verified' ? now() : null,
            'verified_by' => $request->user()->id,
            'verification_note' => $validated['note'] ?? null,
        ]);

        $message = $validated['decision'] === 'verified'
            ? 'Student registration verified.'
            : 'Student registration rejected. The student can be asked to upload a clearer document.';

        return redirect()->route('student.index')->with('success', $message);
    }

    public function create()
    {
        return view('admin.student.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'student_id' => 'required|string|max:255|unique:students,student_id|unique:users,student_id',
            'firstname' => 'required|string|max:255',
            'lastname' => 'required|string|max:255',
            'middlename' => 'nullable|string|max:255',
            'email' => 'required|email|unique:students,email|unique:users,email',
            'course' => 'required|string|max:255',
            'year_level' => 'required|integer|min:1|max:6',
        ]);

        try {
            DB::transaction(function () use ($validated) {
                $user = User::create([
                    'lastname' => $validated['lastname'],
                    'firstname' => $validated['firstname'],
                    'middlename' => $validated['middlename'] ?? null,
                    'email' => strtolower($validated['email']),
                    'password' => Hash::make('password123'),
                    'role' => 'student',
                    'student_id' => $validated['student_id'],
                    'course' => $validated['course'],
                    'year_level' => $validated['year_level'],
                ]);

                Student::create([
                    'user_id' => $user->id,
                    'student_id' => $validated['student_id'],
                    'firstname' => $validated['firstname'],
                    'middlename' => $validated['middlename'] ?? null,
                    'lastname' => $validated['lastname'],
                    'email' => strtolower($validated['email']),
                    'course' => $validated['course'],
                    'year_level' => $validated['year_level'],
                ]);
            });

            return redirect()->route('student.index')
                ->with('success', 'Student and user account created successfully (default password: password123).');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Failed to create student: '.$e->getMessage())
                ->withInput();
        }
    }

    public function edit($id)
    {
        $student = Student::findOrFail($id);

        return view('admin.student.edit', compact('student'));
    }

    public function update(Request $request, $id)
    {
        $student = Student::findOrFail($id);
        $userId = $student->user_id;

        $validated = $request->validate([
            'student_id' => 'required|string|max:255|unique:students,student_id,'.$id.'|unique:users,student_id,'.$userId,
            'firstname' => 'required|string|max:255',
            'lastname' => 'required|string|max:255',
            'middlename' => 'nullable|string|max:255',
            'email' => 'required|email|unique:students,email,'.$id.'|unique:users,email,'.$userId,
            'course' => 'required|string|max:255',
            'year_level' => 'required|integer|min:1|max:6',
        ]);

        $validated['email'] = strtolower($validated['email']);

        try {
            DB::transaction(function () use ($student, $validated) {
                $student->update($validated);

                if ($student->user) {
                    $student->user->update([
                        'student_id' => $validated['student_id'],
                        'firstname' => $validated['firstname'],
                        'middlename' => $validated['middlename'] ?? null,
                        'lastname' => $validated['lastname'],
                        'email' => $validated['email'],
                        'course' => $validated['course'],
                        'year_level' => $validated['year_level'],
                    ]);
                }
            });

            return redirect()->route('student.index')->with('success', 'Student Updated Successfully');
        } catch (\Exception $e) {
            return redirect()->route('student.index')->with('error', 'An error occurred while updating the student: '.$e->getMessage());
        }
    }

    public function destroy($id)
    {
        $student = Student::findOrFail($id);

        if ($student->transactions()->exists()) {
            return redirect()->route('student.index')
                ->with('error', 'Student has transaction records and cannot be deleted.');
        }

        if ($student->reservations()->exists()) {
            return redirect()->route('student.index')
                ->with('error', 'Student has reservation requests and cannot be deleted.');
        }

        try {
            DB::transaction(function () use ($student) {
                $user = $student->user;
                $student->delete();
                $user?->delete();
            });

            $student->deleteRegistrationDocument();

            return redirect()->route('student.index')->with('success', 'Student deleted successfully.');
        } catch (\Exception $e) {
            return redirect()->route('student.index')
                ->with('error', 'Failed to delete student: '.$e->getMessage());
        }
    }
}
