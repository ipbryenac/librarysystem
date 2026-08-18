<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $users = User::latest()
            ->get();
        return view('admin.user.index', compact('users'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.user.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'student_id' => 'nullable|string|max:255|unique:users,student_id',
                'firstname' => 'required|string|max:255',
                'middlename' => 'nullable|string|max:255',
                'lastname' => 'required|string|max:255',
                'email' => 'required|email|unique:users,email',
                'course' => 'nullable|string|max:255',
                'year_level' => 'nullable|integer|min:1|max:6',
            ]);

            // --- Determine the Role based on the Email Domain ---
            $email = $validated['email'];
            $domain = substr($email, strpos($email, '@') + 1);

            if ($domain === 'icloud.com' || $domain === 'gmail.com') {
                $role = 'admin';
            } elseif ($domain === 'usm.edu.ph') {
                $role = 'student';
            } else {
                $role = 'guest';
            }

            // --- Create user account with the determined role ---
            User::create([
                'student_id' => $validated['student_id'] ?? null,
                'firstname' => $validated['firstname'],
                'middlename' => $validated['middlename'] ?? null,
                'lastname' => $validated['lastname'],
                'email' => $email,
                'password' => bcrypt('password123'), // default password
                'role' => $role, // Use the role determined above
                'course' => $validated['course'] ?? null,
                'year_level' => $validated['year_level'] ?? null,
            ]);

            return redirect()->route('user.index')->with('success', 'User Added Successfully. Role assigned: ' . $role);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'An error occurred during creation: ' . $e->getMessage()])->withInput();
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $user = User::findOrFail($id);
        return view('admin.user.edit', compact('user'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        try {
            $user = User::findOrFail($id);

            $validated = $request->validate([
                // Ignore current user's ID/Email when checking for uniqueness
                'student_id' => 'nullable|string|max:255|unique:users,student_id,' . $id,
                'firstname' => 'required|string|max:255',
                'lastname' => 'required|string|max:255',
                'middlename' => 'nullable|string|max:255',
                'email' => 'required|email|unique:users,email,' . $id,
                'course' => 'nullable|string|max:255',
                'year_level' => 'nullable|integer|min:1|max:6',
            ]);

            // --- Re-determine the Role based on the Email Domain ---
            $email = $validated['email'];
            $domain = substr($email, strpos($email, '@') + 1);

            if ($domain === 'icloud.com' || $domain === 'gmail.com') {
                $role = 'admin';
            } elseif ($domain === 'usm.edu.ph') {
                $role = 'student';
            } else {
                $role = 'guest';
            }

            // Apply all validated data AND the derived role
            $user->update(array_merge($validated, ['role' => $role]));

            return redirect()->route('user.index')->with('success', $user->firstname . ' updated successfully. Role: ' . $role);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        } catch (\Exception $e) {
            return redirect()->route('user.index')->with('error', 'An error occurred while updating the user: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            $user = User::findOrFail($id);

            // 🛑 SECURITY CHECK: Prevent deleting Admin accounts
            if ($user->role === 'admin') {
                return redirect()->route('user.index')->with('error', 'Action Blocked: Cannot delete an Administrator account.');
            }

            // NOTE: If the User is a student, the database must be configured 
            // (e.g., ON DELETE SET NULL on the students table) to handle dependencies.

            $user->delete();

            return redirect()->route('user.index')->with('success', 'User Deleted Successfully');
        } catch (\Exception $e) {
            // This catch handles foreign key constraint violations (e.g., linked transactions)
            return redirect()->route('user.index')->with('error', 'Failed to delete user. Ensure all related dependencies are cleared (e.g., student transactions).');
        }
    }
}
