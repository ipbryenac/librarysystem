<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BookController extends Controller
{
    public function index()
    {
        // Eager load category to avoid N+1 problem
        $books = Book::with('category')
            ->where('is_active', 1)
            ->latest()
            ->get();

        return view('admin.book.index', compact('books'));
    }

    // Show create form
    public function create()
    {
        $categories = Category::all();
        return view('admin.book.create', compact('categories'));
    }

    // Store book
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'isbn' => 'nullable|string|max:255|unique:books,isbn',
                'author' => 'required|string|max:255',
                'category_id' => 'required|exists:categories,id',
            ]);

            // --- ISBN Generation and Assignment ---
            // Only generate if the user did not provide one
            if (empty($validated['isbn'])) {
                // Use a unique prefix with random string to be safer than a simple number range
                $validated['isbn'] = 'ISBN-' . strtoupper(Str::random(12));
            }
            $validated['is_active'] = 1; // Always activate new books

            Book::create($validated);

            return redirect()->route('book.index')->with('success', 'Book Added Successfully');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to add book: ' . $e->getMessage())->withInput();
        }
    }

    // Edit entry
    public function edit($id)
    {
        $book = Book::findOrFail($id);
        $categories = Category::all();
        return view('admin.book.edit', compact('book', 'categories'));
    }

    // Update book
    public function update(Request $request, $id)
    {
        $book = Book::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            // Ignore current book's ID when checking for uniqueness
            'isbn' => 'nullable|string|max:255|unique:books,isbn,' . $id,
            'is_active' => 'required|boolean',
            'author' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
        ]);

        // Remove ISBN if it's empty string submitted by the form
        if (empty($validated['isbn'])) {
            unset($validated['isbn']);
        }

        $book->update($validated);
        return redirect()->route('book.index')->with('success', 'Book Updated Successfully');
    }

    // Delete entry
    public function destroy(string $id)
    {
        try {
            $book = Book::findOrFail($id);

            // ... (Active Borrows Check remains the same) ...

            if ($book->transactions()->whereNull('return_date')->exists()) {
                return back()->with('error', 'Cannot archive book: One or more copies are currently borrowed.');
            }

            // 2. Soft Delete: This sets 'deleted_at'.
            $book->delete();

            return redirect()->route('book.index')->with('success', 'Book archived successfully. History preserved.');
        } catch (\Exception $e) {
            // 🛑 CRITICAL CHANGE HERE: Instead of hiding the error, show the specific message.
            return redirect()->route('book.index')->with('error', 'ARCHIVE FAILED: ' . $e->getMessage());
        }
    }
}
