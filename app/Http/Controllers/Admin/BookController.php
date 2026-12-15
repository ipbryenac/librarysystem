<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Category;
use App\Rules\IsbnCode;
use App\Support\EbookLibrary;
use App\Support\Isbn;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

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

        $archived = $request->boolean('archived');

        $books = ($archived ? Book::onlyTrashed() : Book::query())
            ->with('category')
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
            ->when($archived, fn ($query) => $query->latest('deleted_at'))
            ->when(! $archived, fn ($query) => $query->latest('id'))
            ->get();

        $categories = Category::orderBy('name')->get();
        $archivedCount = Book::onlyTrashed()->count();

        return view('admin.book.index', compact('books', 'categories', 'search', 'categoryIds', 'archived', 'archivedCount'));
    }

    public function create()
    {
        $categories = Category::orderBy('name')->get();

        return view('admin.book.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $request->merge(['isbn' => Isbn::sanitize($request->input('isbn'))]);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'isbn' => ['nullable', 'string', 'max:64', 'unique:books,isbn', new IsbnCode],
            'author' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            // Physical copies owned. Blank/absent keeps the 1-copy default.
            'copies' => 'nullable|integer|min:1|max:999',
            'is_active' => 'nullable|boolean',
            'publisher' => 'nullable|string|max:255',
            'published_year' => 'nullable|integer|min:1400|max:'.(now()->year + 1),
            'pages' => 'nullable|integer|min:1|max:100000',
            'language' => 'nullable|string|max:40',
            'book_type' => 'nullable|string|in:hardbound,paperback,spiral,board,leather,other',
            'ebook_slug' => ['nullable', 'string', Rule::in(array_keys(EbookLibrary::options()))],
            'cover_url' => 'nullable|url|max:500',
        ]);

        $validated['copies'] = $validated['copies'] ?? 1;
        $validated['is_active'] = $request->has('is_active') ? (int) $request->boolean('is_active') : 1;
        $validated['isbn_country'] = Isbn::country($validated['isbn'] ?? null);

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

        $request->merge(['isbn' => Isbn::sanitize($request->input('isbn'))]);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'isbn' => ['nullable', 'string', 'max:64', 'unique:books,isbn,'.$id, new IsbnCode],
            'is_active' => 'required|boolean',
            'author' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'copies' => 'nullable|integer|min:1|max:999',
            'publisher' => 'nullable|string|max:255',
            'published_year' => 'nullable|integer|min:1400|max:'.(now()->year + 1),
            'pages' => 'nullable|integer|min:1|max:100000',
            'language' => 'nullable|string|max:40',
            'book_type' => 'nullable|string|in:hardbound,paperback,spiral,board,leather,other',
            'ebook_slug' => ['nullable', 'string', Rule::in(array_keys(EbookLibrary::options()))],
            'cover_url' => 'nullable|url|max:500',
        ]);

        if (empty($validated['isbn'])) {
            unset($validated['isbn']);
        }

        $validated['isbn_country'] = Isbn::country($validated['isbn'] ?? $book->isbn);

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

    public function restore(string $id)
    {
        $book = Book::withTrashed()->findOrFail($id);

        if (! $book->trashed()) {
            return redirect()->route('book.index')
                ->with('error', 'This book is not archived.');
        }

        // Defensive: the unique ISBN index already spans archived rows, but
        // never restore over an active book carrying the same number.
        if (! empty($book->isbn)) {
            $conflict = Book::where('isbn', $book->isbn)
                ->where('id', '!=', $book->id)
                ->first();

            if ($conflict !== null) {
                return redirect()->route('book.index', ['archived' => 1])
                    ->with('error', 'Cannot restore “'.$book->name.'”: ISBN '.$book->isbn.' is already used by “'.$conflict->name.'”.');
            }
        }

        $book->restore();

        return redirect()->route('book.index')
            ->with('success', 'Book “'.$book->name.'” restored to the shelves.');
    }
}
