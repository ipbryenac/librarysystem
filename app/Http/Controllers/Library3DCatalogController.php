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
        $books = Book::with('category')
            ->where('is_active', 1)
            ->withCount('activeTransactions')
            ->orderBy('name')
            ->take(self::MAX_RENDERED_BOOKS)
            ->get()
            ->map(fn (Book $book) => [
                'id' => $book->id,
                'title' => $book->name,
                'author' => $book->author,
                'isbn' => $book->isbn,
                'category' => $book->category?->name ?? 'Uncategorized',
                'copies' => (int) $book->copies,
                'availableCopies' => max(0, (int) $book->copies - (int) $book->active_transactions_count),
                'available' => $book->active_transactions_count < $book->copies,
            ])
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