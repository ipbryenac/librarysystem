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
            <p class="page-sub">{{ ($archived ?? false) ? 'Archived volumes — hidden from the catalog, kept with their history.' : 'Every volume in the collection — search, filter and tend the catalog.' }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if($archived ?? false)
                <a class="btn btn-secondary" href="{{ route('book.index') }}">
                    <x-icon name="book" class="h-4 w-4" />
                    <span class="sm:hidden">Active</span>
                    <span class="hidden sm:inline">Active Books</span>
                </a>
            @else
                <a class="btn btn-secondary" href="{{ route('book.index', ['archived' => 1]) }}">
                    <x-icon name="archive" class="h-4 w-4" />
                    <span>Archived</span>
                    @if(($archivedCount ?? 0) > 0)
                        <span class="badge badge-neutral">{{ $archivedCount }}</span>
                    @endif
                </a>
            @endif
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
                <h2 class="card-title">{{ ($archived ?? false) ? 'Archived Books' : 'List of Books' }}</h2>
                <p class="card-subtitle">{{ $books->count() }} {{ Str::plural('volume', $books->count()) }} {{ ($archived ?? false) ? 'archived' : 'on display' }}</p>
            </div>

            <form method="GET" action="{{ route('book.index') }}" class="flex flex-wrap items-center gap-2">
                @if($archived ?? false)
                    <input type="hidden" name="archived" value="1">
                @endif
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-walnut-300 dark:text-walnut-500">
                        <x-icon name="search" class="h-4 w-4" />
                    </span>
                    <input type="text" name="search" class="input w-56 pl-9 sm:w-64" placeholder="Search title, author, ISBN…" value="{{ $search ?? '' }}">
                </div>
                <x-category-filter :categories="$categories" :selected="$categoryIds" />
                <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
                @if($search !== '' || !empty($categoryIds))
                    <a href="{{ route('book.index', ($archived ?? false) ? ['archived' => 1] : []) }}" class="btn btn-ghost btn-sm">Reset</a>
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
                            <th scope="col">{{ ($archived ?? false) ? 'Archived At' : 'Updated At' }}</th>
                            <th scope="col" class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($books as $book)
                            <tr>
                                <td class="text-walnut-400 dark:text-walnut-300">{{ $book->id }}</td>
                                <td class="cell-strong">
                                    <span class="inline-flex flex-wrap items-center gap-1.5">
                                        {{ $book->name }}
                                        @if ($book->hasEbook())
                                            <x-ebook-badge />
                                        @endif
                                    </span>
                                </td>
                                <td>{{ $book->author }}</td>
                                <td>{{ $book->category->name ?? 'N/A' }}</td>
                                <td class="whitespace-nowrap">
                                    <span class="font-semibold text-ink dark:text-parchment-50">{{ $book->availableCopies() }}</span>
                                    <span class="text-xs text-walnut-400 dark:text-walnut-300">of {{ $book->copies }}</span>
                                </td>
                                <td>
                                    @if($archived ?? false)
                                        <span class="badge badge-neutral">Archived</span>
                                    @elseif($book->isBorrowed())
                                        <span class="badge badge-warning">Borrowed</span>
                                    @elseif($book->is_active)
                                        <span class="badge badge-success">Available</span>
                                    @else
                                        <span class="badge badge-neutral">Not Available</span>
                                    @endif
                                </td>
                                <td><code class="isbn">{{ $book->isbn ?: 'No ISBN' }}</code></td>
                                <td class="whitespace-nowrap text-xs text-walnut-400 dark:text-walnut-300">{{ $book->date_added }}</td>
                                <td class="whitespace-nowrap text-xs text-walnut-400 dark:text-walnut-300">{{ ($archived ?? false) ? $book->deleted_at : $book->updated_at }}</td>
                                <td>
                                    <div class="flex items-center justify-end gap-1.5">
                                        @if($archived ?? false)
                                            <form action="{{ route('book.restore', $book->id) }}" method="POST" data-confirm="Restore this book to the shelves?" data-confirm-ok="Restore book">
                                                @csrf
                                                <button type="submit" class="btn btn-secondary btn-sm" title="Restore Book" aria-label="Restore {{ $book->name }}">
                                                    <x-icon name="restore" class="h-4 w-4" />
                                                    Restore
                                                </button>
                                            </form>
                                        @else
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
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="py-10 text-center text-walnut-400 dark:text-walnut-300">
                                    <x-icon name="book" class="mx-auto mb-2 h-8 w-8 opacity-40" />
                                    {{ ($archived ?? false) ? 'No archived books yet.' : 'No books found.' }}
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
