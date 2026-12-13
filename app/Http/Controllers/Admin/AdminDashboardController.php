<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Category;
use App\Models\Reservation;
use App\Models\Student;
use App\Models\Transaction;
use Carbon\Carbon;

class AdminDashboardController extends Controller
{
    public function index()
    {
        $today = now()->toDateString();

        $totalBooks = Book::count();
        // Physical copies on the shelf across the active collection.
        $availableBooks = Book::where('is_active', 1)
            ->withCount('activeTransactions')
            ->get()
            ->sum(fn (Book $book) => $book->availableCopies());
        $totalStudents = Student::count();
        $pendingVerifications = Student::where('verification_status', 'pending')->count();

        // Sweep stale holds first so the count only shows actionable requests.
        Reservation::where('status', 'pending')
            ->where('expires_at', '<', now())
            ->update(['status' => 'expired']);
        $pendingReservations = Reservation::where('status', 'pending')->count();
        $totalCategories = Category::count();
        $activeLoans = Transaction::whereNull('return_date')->count();
        $overdueLoans = Transaction::whereNull('return_date')
            ->whereDate('due_date', '<', $today)
            ->count();
        $returnedLoans = Transaction::whereNotNull('return_date')->count();

        $recentTransactions = Transaction::with([
            'student',
            'book' => fn ($q) => $q->withTrashed(),
        ])
            ->latest('id')
            ->take(8)
            ->get();

        $newArrivals = Book::with('category')
            ->withCount('activeTransactions')
            ->latest('id')
            ->take(5)
            ->get();

        $overdueTransactions = Transaction::with([
            'student',
            'book' => fn ($q) => $q->withTrashed(),
        ])
            ->whereNull('return_date')
            ->whereDate('due_date', '<', $today)
            ->orderBy('due_date')
            ->take(5)
            ->get();

        $categoryBreakdown = Category::withCount('books')
            ->orderByDesc('books_count')
            ->get();

        $months = collect(range(5, 0))->map(fn ($offset) => Carbon::now()->startOfMonth()->subMonths($offset));
        $monthlyLabels = $months->map(fn ($m) => $m->format('M Y'))->values();
        $monthlyBorrowed = $months->map(function ($m) {
            return Transaction::whereYear('date_borrowed', $m->year)
                ->whereMonth('date_borrowed', $m->month)
                ->count();
        })->values();
        $monthlyReturned = $months->map(function ($m) {
            return Transaction::whereNotNull('return_date')
                ->whereYear('return_date', $m->year)
                ->whereMonth('return_date', $m->month)
                ->count();
        })->values();

        return view('admin.dashboard', compact(
            'totalBooks',
            'availableBooks',
            'totalStudents',
            'pendingVerifications',
            'pendingReservations',
            'totalCategories',
            'activeLoans',
            'overdueLoans',
            'returnedLoans',
            'recentTransactions',
            'newArrivals',
            'overdueTransactions',
            'categoryBreakdown',
            'monthlyLabels',
            'monthlyBorrowed',
            'monthlyReturned'
        ));
    }
}
