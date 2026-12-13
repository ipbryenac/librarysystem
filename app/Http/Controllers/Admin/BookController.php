<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BookController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $categoryIds = collect((array) $request->input('category_id', []))
            ->filter(fn ($id) => $id !== null && $id !== '')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $books = Book::with('category')
            ->withCount('activeTransactions')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('author', 'like', "%{$search}%")
                        ->orWhere('isbn', 'like', "%{$search}%");
                });
            })
            ->when($categoryIds !== [], function ($query) use ($categoryIds) {
                $query->whereIn('category_id', $categoryIds);
            })
            ->latest('id')
            ->get();

        $categories = Category::orderBy('name')->get();

        return view('admin.book.index', compact('books', 'categories', 'search', 'categoryIds'));
    }

    public function create()
    {
        $categories = Category::orderBy('name')->get();

        return view('admin.book.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'isbn' => 'nullable|string|max:255|unique:books,isbn',
            'author' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            // Physical copies owned. Blank/absent keeps the 1-copy default.
            'copies' => 'nullable|integer|min:1|max:999',
            'is_active' => 'nullable|boolean',
        ]);

        if (empty($validated['isbn'])) {
            $validated['isbn'] = 'ISBN-'.strtoupper(Str::random(12));
        }

        $validated['copies'] = $validated['copies'] ?? 1;
        $validated['is_active'] = $request->has('is_active') ? (int) $request->boolean('is_active') : 1;

        Book::create($validated);

        return $this->redirectAfterSave($request, 'Book Added Successfully');
    }

    public function edit($id)
    {
        $book = Book::findOrFail($id);
        $categories = Category::orderBy('name')->get();

        return view('admin.book.edit', compact('book', 'categories'));
    }

    public function update(Request $request, $id)
    {
        $book = Book::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'isbn' => 'nullable|string|max:255|unique:books,isbn,'.$id,
            'is_active' => 'required|boolean',
            'author' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'copies' => 'nullable|integer|min:1|max:999',
        ]);

        if (empty($validated['isbn'])) {
            unset($validated['isbn']);
        }

        if (! isset($validated['copies'])) {
            unset($validated['copies']);
        }

        $book->update($validated);

        return $this->redirectAfterSave($request, 'Book Updated Successfully');
    }

    /**
     * Book forms opened from the 3D catalog pass return_to=catalog3d so a new
     * shelf item appears on the shelf row straight after saving.
     */
    private function redirectAfterSave(Request $request, string $message)
    {
        if ($request->input('return_to') === 'catalog3d') {
            return redirect()->route('catalog3d')->with('success', $message);
        }

        return redirect()->route('book.index')->with('success', $message);
    }

    public function destroy(string $id)
    {
        $book = Book::findOrFail($id);

        if ($book->activeTransactions()->exists()) {
            return back()->with('error', 'Cannot archive book: One or more copies are currently borrowed.');
        }

        if ($book->pendingReservations()->exists()) {
            return back()->with('error', 'Cannot archive book: copies are reserved by pending pickup requests.');
        }

        $book->delete();

        return redirect()->route('book.index')->with('success', 'Book archived successfully. History preserved.');
    }
}
