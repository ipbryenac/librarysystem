<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\Book;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

// use function Symfony\Component\Translation\t;

class TransactionController extends Controller
{
    //
    public function index()
    {
        //
        $transactions = Transaction::with(['student', 'book' => function ($query) {
            $query->withTrashed();
        }])
            ->latest()
            ->get();
        return view('admin.transaction.index', compact('transactions'));
    }

    public function create()
    {
        $books = Book::withoutTrashed()->get();
        $students = \App\Models\Student::all();
        return view('admin.transaction.create', compact('books', 'students'));
    }
    public function store(Request $request)
    {
        $validated = $request->validate([
            'student_id' => 'required|integer|exists:students,id',
            'book_id' => 'required|integer|exists:books,id',
        ]);
        try {
            Transaction::create(
                [
                    'txn_no' => 'TXN-' . strtoupper(Str::random(8)),
                    'student_id' => $request->input('student_id'),
                    'book_id' => $request->input('book_id'),
                    'by' => 'admin: ' . Auth::user()->firstname . ' ' . Auth::user()->lastname,
                    'date_added' => now(),
                    'date_borrowed' => now(),
                    'due_date' => now()->addDays(14),
                ]
            );
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to add transaction: ' . $e->getMessage());
        }

        return redirect()->route('transaction.index')->with('success', 'Transaction Added Successfully');
    }

    public function edit(Transaction $transaction)
    {
        // Fetch lists for dropdowns
        $books = Book::all();
        // Fetch students from the dedicated Student model/table!
        $students = \App\Models\Student::all(); // Assuming you have an App\Models\Student model

        return view('admin.transaction.edit', compact('transaction', 'books', 'students'));
    }

    public function update(Request $request, Transaction $transaction)
    {
        // The 'student_id' input from the form MUST exist in the 'students' table.
        $validated = $request->validate([
            'student_id' => 'required|integer|exists:students,id',
            'book_id' => 'required|integer|exists:books,id',
            'due_date' => 'required|date',
        ]);

        // ... rest of the update method ...

        try {
            $transaction->update([
                'student_id' => $validated['student_id'], // This is now a students.id
                'book_id' => $validated['book_id'],
                'due_date' => $validated['due_date'],

            ]);

            return redirect()->route('transaction.index')->with('success', 'Transaction Updated Successfully');
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to update transaction: ' . $e->getMessage());
        }
    }
    public function destroy(string $id)
    {
        try {
            $transaction = Transaction::findOrFail($id);
            $transaction->delete();
            return redirect()->route('transaction.index')->with('success', 'Transaction Deleted Successfully');
        } catch (\Exception $e) {
            return redirect()->route('transaction.index')->with('error', 'Failed to delete transaction.');
        }
    }
}
