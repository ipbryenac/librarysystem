<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\BookController;
use App\Http\Controllers\Admin\BookLookupController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ReservationController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\TransactionController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Library3DCatalogController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReaderController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\Student\DashboardController as StudentDashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index']);

// Shared read-only 3D catalog (admins and students)
Route::middleware('auth')->get('/catalog-3d', [Library3DCatalogController::class, 'index'])->name('catalog3d');

// Immersive online reader for books with an installed ebook pack.
Route::middleware('auth')->get('/read/{book}', [ReaderController::class, 'show'])->name('reader.show');

// Admin routes
Route::middleware(['auth', 'admin'])->prefix('admin')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    // Admin CRUD routes
    Route::resource('user', UserController::class);
    Route::resource('category', CategoryController::class);
    // ISBN resolution for the Add/Edit Book forms. Declared before the
    // resource so "book/lookup" is not captured by book/{book}.
    Route::get('book/lookup', BookLookupController::class)->name('book.lookup')->middleware('throttle:60,1');
    // Archived (soft-deleted) books can be restored from the shelves list.
    Route::post('book/{book}/restore', [BookController::class, 'restore'])->name('book.restore');
    Route::resource('book', BookController::class);
    // Registration document review (private file, admin only).
    Route::get('student/{student}/verification', [StudentController::class, 'verification'])->name('student.verification');
    Route::get('student/{student}/document', [StudentController::class, 'document'])->name('student.document');
    Route::post('student/{student}/verification', [StudentController::class, 'verify'])->name('student.verify');
    Route::resource('student', StudentController::class);

    // Reservations (Circulation)
    Route::resource('reservation', ReservationController::class)->except(['create', 'store', 'show', 'edit', 'update', 'destroy']);
    Route::delete('reservation/{reservation}', [ReservationController::class, 'cancel'])->name('reservation.cancel');
    Route::get('reservation/verify/{token}', [ReservationController::class, 'verify'])->name('reservation.verify');
    Route::post('reservation/verify/{token}', [ReservationController::class, 'fulfill'])->name('reservation.fulfill');
    Route::get('reservation/{reservation}/receipt', [ReservationController::class, 'receipt'])->name('reservation.receipt');

    Route::post('transaction/{transaction}/return', [TransactionController::class, 'returnBook'])->name('transaction.return');
    Route::resource('transaction', TransactionController::class);
});

// Student routes
Route::middleware(['auth', 'student'])->prefix('student')->group(function () {
    Route::get('/dashboard', [StudentDashboardController::class, 'index'])->name('student.dashboard');
    Route::post('/reservation', [StudentDashboardController::class, 'requestBorrow'])->name('student.reservation.store');
    Route::get('/reservation/{reservation}/slip', [StudentDashboardController::class, 'claimSlip'])->name('student.reservation.slip');
    Route::get('/reservation/{reservation}/receipt', [StudentDashboardController::class, 'reservationReceipt'])->name('student.reservation.receipt');
    Route::delete('/reservation/{reservation}', [StudentDashboardController::class, 'cancelReservation'])->name('student.reservation.cancel');
    // Legacy borrow route (now creates a reservation)
    Route::post('/borrow', [StudentDashboardController::class, 'borrowBook'])->name('student.borrow');
});

// Profile and appearance routes (all authenticated users)
Route::middleware('auth')->group(function () {
    Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
