<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Category;

class HomeController extends Controller
{
    /**
     * Render the public landing page.
     *
     * The slim $stats payload powers both the HTML stat chips and the
     * data-driven 3D hero background (see resources/js/3d/hero.js), so the
     * page degrades gracefully when three.js is not available.
     */
    public function index()
    {
        $stats = [
            'totalBooks' => Book::where('is_active', 1)->count(),
            'availableBooks' => Book::where('is_active', 1)
                ->withCount('activeTransactions')
                ->get()
                ->sum(fn (Book $book) => $book->availableCopies()),
            'categories' => Category::count(),
        ];

        return view('welcome', compact('stats'));
    }
}