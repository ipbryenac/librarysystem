<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $role = $request->input('role');
        $search = trim((string) $request->input('search', ''));

        $users = User::when($role && in_array($role, ['admin', 'student', 'guest'], true), function ($query) use ($role) {
            $query->where('role', $role);
        })
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('firstname', 'like', "%{$search}%")
                        ->orWhere('lastname', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('student_id', 'like', "%{$search}%");
                });
            })
            ->latest('id')
            ->get();

        return view('admin.user.index', compact('users', 'role', 'search'));
    }

    public function create(Request $request)
    {
        $defaultRole = in_array($request->query('role'), ['admin', 'student'], true)
            ? $request->query('role')
            : 'student';

        return view('admin.user.create', compact('defaultRole'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'role' => ['required', Rule::in(['admin', 'student'])],
            'student_id' => [
                Rule::requiredIf($request->input('role') === 'student'),
                'nullable',
                'string',
                'max:255',
                'unique:users,student_id',
                'unique:students,student_id',
            ],
            'firstname' => 'required|string|max:255',
            'middlename' => 'nullable|string|max:255',
            'lastname' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email|unique:students,email',
            'course' => [
                Rule::requiredIf($request->input('role') === 'student'),
                'nullable',
                'string',
                'max:255',
            ],
            'year_level' => [
                Rule::requiredIf($request->input('role') === 'student'),
                'nullable',
                'integer',
                'min:1',
                'max:6',
            ],
            'password' => 'nullable|string|min:8',
        ]);

        $email = strtolower($validated['email']);
        $password = ! empty($validated['password']) ? $validated['password'] : 'password123';
        $isStudent = $validated['role'] === 'student';

        DB::transaction(function () use ($validated, $email, $password, $isStudent) {
            $user = User::create([
                'student_id' => $isStudent ? ($validated['student_id'] ?? null) : null,
                'firstname' => $validated['firstname'],
                'middlename' => $validated['middlename'] ?? null,
                'lastname' => $validated['lastname'],
                'email' => $email,
                'password' => Hash::make($password),
                'role' => $validated['role'],
                'course' => $isStudent ? ($validated['course'] ?? null) : null,
                'year_level' => $isStudent ? ($validated['year_level'] ?? null) : null,
            ]);

            if ($isStudent) {
                Student::create([
                    'user_id' => $user->id,
                    'student_id' => $validated['student_id'],
                    'firstname' => $validated['firstname'],
                    'middlename' => $validated['middlename'] ?? null,
                    'lastname' => $validated['lastname'],
                    'email' => $email,
                    'course' => $validated['course'],
                    'year_level' => $validated['year_level'],
                ]);
            }
        });

        return redirect()->route('user.index')->with('success', 'User Added Successfully. Role assigned: '.$validated['role']);
    }

    public function edit($id)
    {
        $user = User::findOrFail($id);

        return view('admin.user.edit', compact('user'));
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);
        $studentId = $user->student?->id;

        $validated = $request->validate([
            'role' => ['required', Rule::in(['admin', 'student'])],
            'student_id' => [
                Rule::requiredIf($request->input('role') === 'student'),
                'nullable',
                'string',
                'max:255',
                Rule::unique('users', 'student_id')->ignore($id),
                Rule::unique('students', 'student_id')->ignore($studentId),
            ],
            'firstname' => 'required|string|max:255',
            'lastname' => 'required|string|max:255',
            'middlename' => 'nullable|string|max:255',
            'email' => [
                'required',
                'email',
                Rule::unique('users', 'email')->ignore($id),
                Rule::unique('students', 'email')->ignore($studentId),
            ],
            'course' => [
                Rule::requiredIf($request->input('role') === 'student'),
                'nullable',
                'string',
                'max:255',
            ],
            'year_level' => [
                Rule::requiredIf($request->input('role') === 'student'),
                'nullable',
                'integer',
                'min:1',
                'max:6',
            ],
        ]);

        $validated['email'] = strtolower($validated['email']);

        if ($validated['role'] === 'admin') {
            $validated['student_id'] = null;
            $validated['course'] = null;
            $validated['year_level'] = null;

            // Converting a student to an admin removes their student record.
            // If they have borrowing history, block the conversion instead of
            // orphaning that history (or silently deleting it).
            if ($user->student && $user->student->transactions()->exists()) {
                return redirect()->route('user.index')
                    ->with('error', 'Cannot convert to administrator: this student has transaction records. Delete those records first.');
            }
        }

        DB::transaction(function () use ($user, $validated) {
            $user->update($validated);

            if ($validated['role'] === 'admin') {
                $user->student?->delete();
            }

            if ($validated['role'] === 'student') {
                Student::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'student_id' => $validated['student_id'],
                        'firstname' => $validated['firstname'],
                        'middlename' => $validated['middlename'] ?? null,
                        'lastname' => $validated['lastname'],
                        'email' => $validated['email'],
                        'course' => $validated['course'],
                        'year_level' => $validated['year_level'],
                    ]
                );
            }
        });

        return redirect()->route('user.index')->with('success', $user->firstname.' updated successfully. Role: '.$validated['role']);
    }

    public function destroy(string $id)
    {
        $user = User::findOrFail($id);

        if ($user->id === Auth::id()) {
            return redirect()->route('user.index')->with('error', 'Action Blocked: You cannot delete your own account.');
        }

        if ($user->role === 'admin') {
            return redirect()->route('user.index')->with('error', 'Action Blocked: Cannot delete an Administrator account.');
        }

        if ($user->student && $user->student->transactions()->exists()) {
            return redirect()->route('user.index')->with('error', 'Failed to delete user: Linked student has transaction records.');
        }

        $student = $user->student;

        try {
            DB::transaction(function () use ($user) {
                $user->student?->delete();
                $user->delete();
            });

            $student?->deleteRegistrationDocument();

            return redirect()->route('user.index')->with('success', 'User Deleted Successfully');
        } catch (\Exception $e) {
            return redirect()->route('user.index')->with('error', 'Failed to delete user: '.$e->getMessage());
        }
    }
}
