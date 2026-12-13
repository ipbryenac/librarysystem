<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Category;
use App\Models\Transaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $student = $user->student;

        $transactions = $student
            ? $student->transactions()
                ->with(['book' => fn ($q) => $q->withTrashed()->with('category')])
                ->latest('id')
                ->get()
            : collect();

        $activeLoansCount = $transactions->whereNull('return_date')->count();
        $overdueCount = $transactions->filter(fn ($t) => $t->isOverdue())->count();
        $returnedCount = $transactions->whereNotNull('return_date')->count();

        $search = trim((string) $request->input('search', ''));
        $categoryIds = collect((array) $request->input('category_id', []))
            ->filter(fn ($id) => $id !== null && $id !== '')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $books = Book::with('category')
            ->withCount('activeTransactions')
            ->where('is_active', 1)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('author', 'like', "%{$search}%")
                        ->orWhere('isbn', 'like', "%{$search}%");
                });
            })
            ->when($categoryIds !== [], fn ($q) => $q->whereIn('category_id', $categoryIds))
            // Newest arrivals first, so each new addition lands on the top row.
            // The id tie-breaker keeps books added in the same second stable.
            ->orderByDesc('date_added')
            ->orderByDesc('id')
            ->get();

        $categories = Category::orderBy('name')->get();

        return view('student.dashboard', compact(
            'user',
            'student',
            'transactions',
            'activeLoansCount',
            'overdueCount',
            'returnedCount',
            'books',
            'categories',
            'search',
            'categoryIds'
        ));
    }

    /**
     * Self-service checkout: a student borrows an available book directly
     * from their portal, under the same rules as admin lending (single-copy
     * availability). The reader chooses a 7 / 14 / 21-day loan or a custom
     * 1–90 day stay; the due date is stamped from that choice. Returns stay
     * at the front desk — the librarian marks a book returned when it comes
     * back.
     */
    public function borrowBook(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'book_id' => ['required', 'integer', 'exists:books,id'],
            // The parchment dialog offers 7 / 14 / 21 days or a custom stay
            // (1–90 days). Older clients posting nothing still get 14 days.
            'loan_length' => ['nullable', 'in:7,14,21,custom'],
            'custom_days' => ['nullable', 'integer', 'min:1', 'max:90', 'required_if:loan_length,custom'],
        ]);

        $days = 14;
        if (($validated['loan_length'] ?? null) === 'custom') {
            $days = (int) $validated['custom_days'];
        } elseif (! empty($validated['loan_length'])) {
            $days = (int) $validated['loan_length'];
        }

        $student = $request->user()->student;

        if (! $student) {
            return redirect()->route('student.dashboard')
                ->with('error', 'Your account is not linked to a student library profile yet. Please contact the librarian.');
        }

        // Self-registered accounts stay read-only until a librarian has
        // compared the uploaded school ID with the profile.
        if (! $student->isVerified()) {
            return redirect()->route('student.dashboard')
                ->with('error', 'Your registration is still awaiting librarian verification. You can borrow once your student ID document is approved.');
        }

        try {
            // Lock the book row so two students borrowing at the same moment
            // cannot both check out the same copy.
            $transaction = DB::transaction(function () use ($validated, $student, $request, $days) {
                $book = Book::withTrashed()->whereKey($validated['book_id'])->lockForUpdate()->firstOrFail();

                if ($book->trashed() || ! $book->is_active) {
                    throw new \RuntimeException('This book is not available for borrowing.');
                }

                if ($book->activeLoansCount() >= $book->copies) {
                    throw new \RuntimeException('Sorry, all copies of this book are currently on loan.');
                }

                return Transaction::create([
                    'txn_no' => 'TXN-'.strtoupper(Str::random(8)),
                    'student_id' => $student->id,
                    'book_id' => $book->id,
                    'by' => 'student: '.$request->user()->name,
                    'date_added' => now(),
                    'date_borrowed' => now(),
                    'due_date' => now()->addDays($days)->toDateString(),
                ]);
            });
        } catch (\RuntimeException $e) {
            return redirect()->route('student.dashboard')->with('error', $e->getMessage());
        }

        return redirect()->route('student.dashboard')
            ->with('success', 'You borrowed "'.$transaction->book->name.'" for '.$days.' days. Please return it by '.$transaction->due_date->format('M d, Y').'.');
    }
}
