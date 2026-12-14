@extends('admin.layouts.master')
@section('title')
Book | Index
@endsection

@section('contents')
<div class="page-wrap">
    <div class="page-head">
        <div>
            <div class="page-crumb">
                <a href="{{ route('dashboard') }}">Dashboard</a>
                <span aria-hidden="true">/</span>
                <span>Books</span>
            </div>
            <h1 class="page-title">The Shelves</h1>
            <p class="page-sub">Every volume in the collection — search, filter and tend the catalog.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a class="btn btn-secondary" href="{{ route('catalog3d', array_filter(['q' => $search ?? null])) }}">
                <x-icon name="flip" class="h-4 w-4" />
                <span class="sm:hidden">3D view</span>
                <span class="hidden sm:inline">Flip to 3D</span>
            </a>
            <a class="btn btn-primary" href="{{ route('book.create') }}">
                <x-icon name="plus" class="h-4 w-4" />
                Add New Book
            </a>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">List of Books</h2>
                <p class="card-subtitle">{{ $books->count() }} {{ Str::plural('volume', $books->count()) }} on display</p>
            </div>

            <form method="GET" action="{{ route('book.index') }}" class="flex flex-wrap items-center gap-2">
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-walnut-300 dark:text-walnut-500">
                        <x-icon name="search" class="h-4 w-4" />
                    </span>
                    <input type="text" name="search" class="input w-56 pl-9 sm:w-64" placeholder="Search title, author, ISBN…" value="{{ $search ?? '' }}">
                </div>
                <x-category-filter :categories="$categories" :selected="$categoryIds" />
                <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
                @if($search !== '' || !empty($categoryIds))
                    <a href="{{ route('book.index') }}" class="btn btn-ghost btn-sm">Reset</a>
                @endif
            </form>
        </div>

        <div class="card-body">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th scope="col">Name</th>
                            <th scope="col">Author</th>
                            <th scope="col">Category</th>
                            <th scope="col">Copies</th>
                            <th scope="col">Status</th>
                            <th scope="col">ISBN</th>
                            <th scope="col">Date Added</th>
                            <th scope="col">Updated At</th>
                            <th scope="col" class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($books as $book)
                            <tr>
                                <td class="text-walnut-400 dark:text-walnut-300">{{ $book->id }}</td>
                                <td class="cell-strong">{{ $book->name }}</td>
                                <td>{{ $book->author }}</td>
                                <td>{{ $book->category->name ?? 'N/A' }}</td>
                                <td class="whitespace-nowrap">
                                    <span class="font-semibold text-ink dark:text-parchment-50">{{ $book->availableCopies() }}</span>
                                    <span class="text-xs text-walnut-400 dark:text-walnut-300">of {{ $book->copies }}</span>
                                </td>
                                <td>
                                    @if($book->isBorrowed())
                                        <span class="badge badge-warning">Borrowed</span>
                                    @elseif($book->is_active)
                                        <span class="badge badge-success">Available</span>
                                    @else
                                        <span class="badge badge-neutral">Not Available</span>
                                    @endif
                                </td>
                                <td><code class="isbn">{{ $book->isbn ?: 'No ISBN' }}</code></td>
                                <td class="whitespace-nowrap text-xs text-walnut-400 dark:text-walnut-300">{{ $book->date_added }}</td>
                                <td class="whitespace-nowrap text-xs text-walnut-400 dark:text-walnut-300">{{ $book->updated_at }}</td>
                                <td>
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a href="{{ route('book.edit', $book->id) }}"
                                            class="btn btn-secondary btn-icon" title="Edit Book" aria-label="Edit {{ $book->name }}">
                                            <x-icon name="pencil" class="h-4 w-4" />
                                        </a>

                                        <form action="{{ route('book.destroy', $book->id) }}" method="POST" data-confirm="Are you sure you want to archive this book?" data-confirm-ok="Archive book">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-icon" title="Archive Book" aria-label="Archive {{ $book->name }}">
                                                <x-icon name="trash" class="h-4 w-4" />
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="py-10 text-center text-walnut-400 dark:text-walnut-300">
                                    <x-icon name="book" class="mx-auto mb-2 h-8 w-8 opacity-40" />
                                    No books found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
