<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Student;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $status = $request->input('status', 'all');

        $transactions = Transaction::with(['student', 'book' => function ($query) {
            $query->withTrashed();
        }])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('txn_no', 'like', "%{$search}%")
                        ->orWhereHas('student', function ($sq) use ($search) {
                            $sq->where('firstname', 'like', "%{$search}%")
                                ->orWhere('lastname', 'like', "%{$search}%")
                                ->orWhere('student_id', 'like', "%{$search}%");
                        })
                        ->orWhereHas('book', function ($bq) use ($search) {
                            $bq->withTrashed()->where('name', 'like', "%{$search}%");
                        });
                });
            })
            ->when($status === 'returned', fn ($q) => $q->whereNotNull('return_date'))
            ->when($status === 'borrowed', fn ($q) => $q->whereNull('return_date')->whereDate('due_date', '>=', now()->toDateString()))
            ->when($status === 'overdue', fn ($q) => $q->whereNull('return_date')->whereDate('due_date', '<', now()->toDateString()))
            ->latest('id')
            ->get();

        return view('admin.transaction.index', compact('transactions', 'search', 'status'));
    }

    public function create()
    {
        $books = Book::where('is_active', 1)
            ->withCount('activeTransactions')
            ->orderBy('name')
            ->get()
            ->filter(fn (Book $book) => $book->availableCopies() > 0)
            ->values();

        $students = Student::orderBy('lastname')->get();

        return view('admin.transaction.create', compact('books', 'students'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'student_id' => 'required|integer|exists:students,id',
            'book_id' => 'required|integer|exists:books,id',
            'due_date' => 'nullable|date|after_or_equal:today',
        ]);

        try {
            DB::transaction(function () use ($validated) {
                $book = Book::where('id', $validated['book_id'])->lockForUpdate()->firstOrFail();

                if (! $book->is_active) {
                    throw new \RuntimeException('Selected book is not available for borrowing.');
                }

                $openLoans = Transaction::where('book_id', $book->id)
                    ->whereNull('return_date')
                    ->count();

                if ($openLoans >= $book->copies) {
                    throw new \RuntimeException('All copies of this title are currently on loan.');
                }

                Transaction::create([
                    'txn_no' => 'TXN-'.strtoupper(Str::random(8)),
                    'student_id' => $validated['student_id'],
                    'book_id' => $validated['book_id'],
                    'by' => 'admin: '.Auth::user()->name,
                    'date_added' => now(),
                    'date_borrowed' => now(),
                    'due_date' => $validated['due_date'] ?? now()->addDays(14)->toDateString(),
                ]);
            });
        } catch (\RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage())->withInput();
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to add transaction: '.$e->getMessage())->withInput();
        }

        return redirect()->route('transaction.index')->with('success', 'Transaction Added Successfully');
    }

    public function returnBook(Transaction $transaction)
    {
        if ($transaction->isReturned()) {
            return redirect()->route('transaction.index')->with('error', 'This book has already been returned.');
        }

        $transaction->update([
            'return_date' => now(),
        ]);

        $message = "Transaction {$transaction->txn_no} marked as returned.";

        if ($transaction->fineAmount() > 0) {
            $message .= ' Overdue fine: '.$transaction->formattedFine().' ('.$transaction->overdueDays().' '.Str::plural('day', $transaction->overdueDays()).' overdue).';
        }

        return redirect()->route('transaction.index')->with('success', $message);
    }

    public function edit(Transaction $transaction)
    {
        $books = Book::withTrashed()
            ->withCount('activeTransactions')
            ->where(function ($query) use ($transaction) {
                $query->where('id', $transaction->book_id)
                    ->orWhere(function ($q) {
                        $q->whereNull('deleted_at')
                            ->where('is_active', 1);
                    });
            })
            ->orderBy('name')
            ->get()
            ->filter(fn (Book $book) => (int) $book->id === (int) $transaction->book_id || $book->availableCopies() > 0)
            ->values();

        $students = Student::orderBy('lastname')->get();

        return view('admin.transaction.edit', compact('transaction', 'books', 'students'));
    }

    public function update(Request $request, Transaction $transaction)
    {
        $validated = $request->validate([
            'student_id' => 'required|integer|exists:students,id',
            'book_id' => 'required|integer|exists:books,id',
            'due_date' => 'required|date',
            'status' => 'required|in:borrowed,returned',
            'return_date' => 'nullable|required_if:status,returned|date',
        ]);

        $markReturned = $validated['status'] === 'returned';

        try {
            DB::transaction(function () use ($transaction, $validated, $markReturned) {
                // The loan ends up (or stays) active unless it is being marked
                // returned, so the copy must be on the shelf.
                if (! $markReturned) {
                    $target = Book::find($validated['book_id']);
                    $openLoans = Transaction::where('book_id', $validated['book_id'])
                        ->whereNull('return_date')
                        ->where('id', '!=', $transaction->id)
                        ->count();

                    if ($target && $openLoans >= $target->copies) {
                        throw new \RuntimeException('All copies of the selected title are already on loan.');
                    }
                }

                $returnDate = null;

                if ($markReturned) {
                    // Keep the time the loan was first checked in, so a date
                    // correction does not reshuffle the register's ordering.
                    $time = $transaction->return_date?->format('H:i:s') ?? now()->format('H:i:s');
                    $returnDate = \Carbon\Carbon::parse($validated['return_date'])->setTimeFromTimeString($time);
                }

                $transaction->update([
                    'student_id' => $validated['student_id'],
                    'book_id' => $validated['book_id'],
                    'due_date' => $validated['due_date'],
                    'return_date' => $returnDate,
                ]);
            });

            return redirect()->route('transaction.index')->with('success', 'Transaction Updated Successfully');
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to update transaction: '.$e->getMessage())->withInput();
        }
    }

    public function destroy(string $id)
    {
        try {
            $transaction = Transaction::findOrFail($id);

            // An unreturned loan is an active circulation record: deleting it
            // would silently make the book available again and erase the loan.
            // Return the book first; only completed records can be deleted.
            if (! $transaction->isReturned()) {
                return redirect()->route('transaction.index')
                    ->with('error', 'Cannot delete an unreturned loan. Mark the book as returned first.');
            }

            $transaction->delete();

            return redirect()->route('transaction.index')->with('success', 'Transaction Deleted Successfully');
        } catch (\Exception $e) {
            return redirect()->route('transaction.index')->with('error', 'Failed to delete transaction.');
        }
    }
}
