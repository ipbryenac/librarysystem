<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Reservation;
use App\Models\Student;
use App\Models\Transaction;
use App\Notifications\ReservationCancelled;
use App\Notifications\ReservationFulfilled;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReservationController extends Controller
{
    /**
     * Display a listing of reservations.
     */
    public function index(Request $request)
    {
        // Lazy-expire any pending reservations past their expiry
        $this->expirePending();

        $search = trim((string) $request->input('search', ''));
        $status = $request->input('status', 'pending');

        $reservations = Reservation::with([
            'student',
            'book' => fn ($q) => $q->withTrashed()->with('category'),
            'completedBy',
            'transaction',
        ])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('res_no', 'like', "%{$search}%")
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
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.reservation.index', compact('reservations', 'search', 'status'));
    }

    /**
     * Show the verification page for a reservation (QR scan landing).
     */
    public function verify(string $token)
    {
        $reservation = Reservation::with([
            'student',
            'book' => fn ($q) => $q->withTrashed()->with('category'),
        ])->where('qr_token', $token)->firstOrFail();

        // If already completed, show the receipt instead
        if ($reservation->isCompleted() && $reservation->transaction) {
            return redirect()->route('reservation.receipt', $reservation->id);
        }

        // If not pending, show status page
        if (! $reservation->isPending()) {
            return view('admin.reservation.verify', compact('reservation'));
        }

        // Check if expired
        if ($reservation->isExpired()) {
            $reservation->update(['status' => 'expired']);

            return view('admin.reservation.verify', compact('reservation'));
        }

        return view('admin.reservation.verify', compact('reservation'));
    }

    /**
     * Confirm and fulfill a reservation - creates the transaction.
     */
    public function fulfill(Request $request, string $token)
    {
        $reservation = Reservation::with(['student', 'book'])->where('qr_token', $token)->firstOrFail();

        if (! $reservation->isPending()) {
            return redirect()->route('reservation.verify', ['token' => $token])
                ->with('error', 'This reservation is no longer pending (status: '.$reservation->status.').');
        }

        if ($reservation->isExpired()) {
            $reservation->update(['status' => 'expired']);

            return redirect()->route('reservation.verify', ['token' => $token])
                ->with('error', 'This reservation has expired.');
        }

        $validated = $request->validate([
            'due_date' => 'required|date|after_or_equal:today',
            'notes' => 'nullable|string|max:500',
        ]);

        try {
            DB::transaction(function () use ($reservation, $validated) {
                // Re-check availability with row lock
                $book = Book::where('id', $reservation->book_id)->lockForUpdate()->firstOrFail();

                if ($book->trashed() || ! $book->is_active) {
                    throw new \RuntimeException('This book is no longer available for borrowing.');
                }

                $openLoans = Transaction::where('book_id', $book->id)
                    ->whereNull('return_date')
                    ->count();

                if ($openLoans >= $book->copies) {
                    throw new \RuntimeException('All copies are currently on loan.');
                }

                // Verify student is still verified
                if (! $reservation->student->isVerified()) {
                    throw new \RuntimeException('Student registration is no longer verified.');
                }

                // Create the actual loan transaction
                $transaction = Transaction::create([
                    'txn_no' => 'TXN-'.strtoupper(Str::random(8)),
                    'student_id' => $reservation->student_id,
                    'book_id' => $reservation->book_id,
                    'by' => 'librarian: '.Auth::user()->name,
                    'date_added' => now(),
                    'date_borrowed' => now(),
                    'due_date' => $validated['due_date'],
                ]);

                // Mark reservation as completed, link to transaction
                $reservation->update([
                    'status' => 'completed',
                    'completed_by' => Auth::id(),
                    'completed_transaction_id' => $transaction->id,
                ]);
            });
        } catch (\RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage())->withInput();
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to complete checkout: '.$e->getMessage())->withInput();
        }

        // Email the student their checkout confirmation — a mail failure
        // must never undo or block a completed loan.
        try {
            $reservation->student?->user?->notify(new ReservationFulfilled($reservation));
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()->route('reservation.receipt', $reservation->id)
            ->with('success', 'Checkout completed successfully.');
    }

    /**
     * Cancel a pending reservation (librarian action).
     */
    public function cancel(Reservation $reservation)
    {
        if (! $reservation->isPending()) {
            return redirect()->route('reservation.index')
                ->with('error', 'Only pending reservations can be cancelled.');
        }

        $reservation->update(['status' => 'cancelled']);

        try {
            $reservation->student?->user?->notify(new ReservationCancelled($reservation));
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()->route('reservation.index')
            ->with('success', 'Reservation cancelled. Copy released.');
    }

    /**
     * Show the final checkout receipt.
     */
    public function receipt(Reservation $reservation)
    {
        $reservation->load([
            'student',
            'book' => fn ($q) => $q->withTrashed()->with('category'),
            'completedBy',
            'transaction',
        ]);

        if (! $reservation->isCompleted() || ! $reservation->transaction) {
            return redirect()->route('reservation.verify', ['token' => $reservation->qr_token])
                ->with('error', 'No checkout receipt available for this reservation.');
        }

        return view('admin.reservation.receipt', compact('reservation'));
    }

    /**
     * Expire pending reservations past their expiry time.
     */
    private function expirePending(): void
    {
        Reservation::where('status', 'pending')
            ->where('expires_at', '<', now())
            ->update(['status' => 'expired']);
    }
}
