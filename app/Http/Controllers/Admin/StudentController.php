<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    public function index()
    { //load all the students from the database
        $students = DB::table('students')
            ->latest()
            ->get();
        $transactions = DB::table('transaction')
            ->latest()
            ->get();

        return view('admin.student.index', compact('students', 'transactions'));
    }
    //  Show the form for creating a new resource.

    public function create()
    {
        return view('admin.student.create');
    }

    public function store(Request $request)
    {
        try {
            // dd($request->all());
            $validated = $request->validate([
                'student_id' => 'required|string|max:255|unique:students,student_id',
                'firstname' => 'required|string|max:255',
                'lastname' => 'required|string|max:255',
                'middlename' => 'nullable|string|max:255',
                'email' => 'required|email|unique:students,email|unique:users,email',
                'course' => 'required|string|max:255',
                'year_level' => 'required|integer|min:1|max:6',
            ]);

            // 1. Create user account for the student
            $user = \App\Models\User::create([
                'lastname' => $validated['lastname'],
                'firstname' => $validated['firstname'],
                'middlename' => $validated['middlename'] ?? null,
                'email' => $validated['email'],
                'password' => bcrypt('password123'),  // default password
                'role' => 'student',
                'student_id' => $validated['student_id'],
                'course' => $validated['course'],
                'year_level' => $validated['year_level'],
            ]);

            // 2. Attach user to student record
            $validated['user_id'] = $user->id;

            // 3. Create student record
            Student::create($validated);

            return redirect()->route('student.index')
                ->with('success', 'Student and user account created successfully.');
        } catch (\Exception $e) {
            dd($e->getMessage());
        }
    }

    //update
    public function edit($id)
    {
        $student = Student::findOrFail($id);
        return view('admin.student.edit', compact('student'));
    }
    public function update(Request $request, $id)
    {
        //
        $student = Student::findOrFail($id);

        $validated = $request->validate([
            'student_id' => 'required|string|max:255|unique:students,student_id,' . $id,
            'firstname' => ' required|string|max:255',
            'lastname' => 'required|string|max:255',
            'middlename' => 'nullable|string|max:255',
            'email' => 'required|email|unique:students,email,' . $id,
            'course' => 'required|string|max:255',
            'year_level' => 'required|integer|min:1|max:6',
        ]);
        try {
            $student = Student::findOrFail($id);
            $student->update($validated);
            return redirect()->route('student.index')->with('success', 'Student Updated Successfully');
        } catch (\Exception $e) {
            return redirect()->route('student.index')->with('error', 'An error occurred while updating the student: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        //
        try {
            $student = Student::findOrFail($id);
            //delete student and associated user
            if ($student->user_id) {
                \App\Models\User::find($student->user_id)?->delete();
            }

            $student->delete();

            return redirect()->route('student.index')->with('success', 'Student deleted successfully.');
        } catch (\Exception $e) {
            return redirect()->route('student.index')->with('error', 'Student has a Transaction record and cannot be deleted.');
        }
    }
}
