<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Category;
use App\Models\Reservation;
use App\Notifications\ReservationRequested;
use Carbon\Carbon;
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
                ->with(['book' => fn ($q) => $q->withTrashed()->with('category'), 'reservation'])
                ->latest('id')
                ->get()
            : collect();

        $activeLoansCount = $transactions->whereNull('return_date')->count();
        $overdueCount = $transactions->filter(fn ($t) => $t->isOverdue())->count();
        $returnedCount = $transactions->whereNotNull('return_date')->count();

        // Pending reservations for the "My Requests" section
        // (expire stale holds lazily — Render Free has no always-on scheduler)
        if ($student) {
            $student->reservations()
                ->where('status', 'pending')
                ->where('expires_at', '<', now())
                ->update(['status' => 'expired']);
        }

        $pendingReservations = $student
            ? $student->reservations()
                ->where('status', 'pending')
                ->with(['book' => fn ($q) => $q->withTrashed()->with('category')])
                ->latest('id')
                ->get()
            : collect();

        $search = trim((string) $request->input('search', ''));
        $categoryIds = collect((array) $request->input('category_id', []))
            ->filter(fn ($id) => $id !== null && $id !== '')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $books = Book::with('category')
            ->withCount(['activeTransactions', 'pendingReservations'])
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
            'pendingReservations',
            'books',
            'categories',
            'search',
            'categoryIds'
        ));
    }

    /**
     * Student requests to borrow a book — creates a pending reservation.
     * The librarian must verify and fulfill it at the desk before the loan starts.
     */
    public function requestBorrow(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'book_id' => ['required', 'integer', 'exists:books,id'],
            'loan_length' => ['required', 'in:7,14,21,custom'],
            'custom_days' => ['nullable', 'integer', 'min:1', 'max:90', 'required_if:loan_length,custom'],
            'pickup_at' => ['required', 'date', 'after_or_equal:today'],
            'pickup_time' => ['nullable', 'date_format:H:i'],
        ]);

        $student = $request->user()->student;

        if (! $student) {
            return redirect()->route('student.dashboard')
                ->with('error', 'Your account is not linked to a student library profile yet. Please contact the librarian.');
        }

        if (! $student->isVerified()) {
            return redirect()->route('student.dashboard')
                ->with('error', 'Your registration is still awaiting librarian verification. You can request to borrow once your student ID document is approved.');
        }

        // Max 3 open requests per student
        if ($student->reservations()->where('status', 'pending')->count() >= 3) {
            return redirect()->route('student.dashboard')
                ->with('error', 'You already have 3 pending requests. Please wait for them to be processed or cancel one before making a new request.');
        }

        $isCustom = ($validated['loan_length'] ?? '') === 'custom';
        $storedLoanLength = $isCustom ? 255 : (int) $validated['loan_length'];
        $customDays = $isCustom ? (int) ($validated['custom_days'] ?? 14) : null;

        // Pickup slot: the chosen time when given, otherwise any time that day.
        $pickupAt = ! empty($validated['pickup_time'] ?? null)
            ? Carbon::parse($validated['pickup_at'].' '.$validated['pickup_time'])
            : Carbon::parse($validated['pickup_at'])->endOfDay();
        $expiresAt = $pickupAt->copy()->addHours(48); // held for 48h past the pickup slot

        try {
            $reservation = DB::transaction(function () use ($validated, $student, $storedLoanLength, $customDays, $pickupAt, $expiresAt) {
                $book = Book::withTrashed()->whereKey($validated['book_id'])->lockForUpdate()->firstOrFail();

                if ($book->trashed() || ! $book->is_active) {
                    throw new \RuntimeException('This book is not available for borrowing.');
                }

                // Check availability including pending holds
                if ($book->availableForReservation() <= 0) {
                    throw new \RuntimeException('Sorry, all copies of this book are currently on loan or reserved.');
                }

                // Prevent duplicate pending request for same title
                if ($book->hasPendingReservationBy($student->id)) {
                    throw new \RuntimeException('You already have a pending request for this book.');
                }

                // Generate unique reservation number and QR token
                $resNo = 'RSV-'.strtoupper(Str::random(8));
                $qrToken = Str::random(64);

                return Reservation::create([
                    'res_no' => $resNo,
                    'student_id' => $student->id,
                    'book_id' => $book->id,
                    'loan_length' => $storedLoanLength,
                    'custom_days' => $customDays,
                    'pickup_at' => $pickupAt,
                    'qr_token' => $qrToken,
                    'status' => 'pending',
                    'expires_at' => $expiresAt,
                ]);
            });
        } catch (\RuntimeException $e) {
            return redirect()->route('student.dashboard')->with('error', $e->getMessage());
        }

        // Email the claim-slip confirmation — never let a mail hiccup
        // block the reservation itself.
        try {
            $request->user()->notify(new ReservationRequested($reservation));
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()->route('student.dashboard')
            ->with('success', 'Request submitted! Your claim slip is ready. Present it at the library desk to collect the book.');
    }

    /**
     * Student cancels their own pending reservation.
     */
    public function cancelReservation(Reservation $reservation): RedirectResponse
    {
        $student = auth()->user()->student;

        if (! $student || $reservation->student_id !== $student->id) {
            return redirect()->route('student.dashboard')
                ->with('error', 'Unauthorized.');
        }

        if (! $reservation->isPending()) {
            return redirect()->route('student.dashboard')
                ->with('error', 'Only pending requests can be cancelled.');
        }

        $reservation->update(['status' => 'cancelled']);

        return redirect()->route('student.dashboard')
            ->with('success', 'Request cancelled. The copy has been released.');
    }

    /**
     * Show the printable claim slip for a reservation.
     */
    public function claimSlip(Reservation $reservation)
    {
        $student = auth()->user()->student;

        if (! $student || $reservation->student_id !== $student->id) {
            abort(403);
        }

        if ($reservation->isPending() && $reservation->isExpired()) {
            $reservation->update(['status' => 'expired']);
        }

        $reservation->load(['book' => fn ($q) => $q->withTrashed()->with('category')]);

        return view('student.reservation-slip', compact('reservation'));
    }

    /**
     * Show the final checkout receipt for the student's own completed reservation.
     */
    public function reservationReceipt(Reservation $reservation)
    {
        $student = auth()->user()->student;

        if (! $student || $reservation->student_id !== $student->id) {
            abort(403);
        }

        $reservation->load([
            'book' => fn ($q) => $q->withTrashed()->with('category'),
            'transaction',
            'student',
        ]);

        if (! $reservation->isCompleted() || ! $reservation->transaction) {
            return redirect()->route('student.dashboard')
                ->with('error', 'No checkout receipt is available for this request yet.');
        }

        return view('student.reservation-receipt', compact('reservation'));
    }

    // Legacy direct borrow route - kept for backward compat but now creates a reservation
    public function borrowBook(Request $request): RedirectResponse
    {
        // Redirect to the new reservation flow
        return $this->requestBorrow($request);
    }
}
