<?php

namespace App\Http\Controllers;

use App\Models\Book;

class Library3DCatalogController extends Controller
{
    /** Maximum number of books the 3D scene will render at once. */
    public const MAX_RENDERED_BOOKS = 600;

    /**
     * Render the shared 3D library catalog (admins and students).
     *
     * The active collection is embedded as JSON on the page; the client-side
     * three.js scene (resources/js/3d/catalog.js) builds the shelves from it,
     * so no separate API endpoint is required.
     */
    public function index()
    {
        $user = auth()->user();
        $student = $user?->student;
        $studentId = $student?->id;

        $books = Book::with('category')
            ->where('is_active', 1)
            ->withCount(['activeTransactions', 'pendingReservations'])
            ->orderBy('name')
            ->take(self::MAX_RENDERED_BOOKS)
            ->get()
            ->map(function (Book $book) use ($studentId) {
                $activeLoans = (int) $book->active_transactions_count;
                $pendingHolds = (int) $book->pending_reservations_count;
                $availableForReservation = max(0, $book->copies - $activeLoans - $pendingHolds);
                $myReservation = $studentId
                    ? $book->pendingReservations()->where('student_id', $studentId)->first()
                    : null;
                $hasMyHold = $myReservation !== null;

                return [
                    'id' => $book->id,
                    'title' => $book->name,
                    'author' => $book->author,
                    'isbn' => $book->isbn,
                    'category' => $book->category?->name ?? 'Uncategorized',
                    'copies' => (int) $book->copies,
                    'activeLoans' => $activeLoans,
                    'pendingHolds' => $pendingHolds,
                    'availableCopies' => max(0, $book->copies - $activeLoans),
                    'availableForReservation' => $availableForReservation,
                    'available' => $availableForReservation > 0,
                    'hasMyHold' => $hasMyHold,
                    'myReservationId' => $myReservation?->id,
                    'hasEbook' => $book->hasEbook(),
                    'readUrl' => $book->hasEbook() ? route('reader.show', $book) : null,
                ];
            })
            ->values();

        return view('library3d.catalog', [
            'catalogData' => [
                'books' => $books,
                'totalCount' => $books->count(),
                'availableCount' => $books->where('available', true)->count(),
            ],
            'books' => $books,
            'totalCount' => $books->count(),
            'availableCount' => $books->where('available', true)->count(),
        ]);
    }
}
