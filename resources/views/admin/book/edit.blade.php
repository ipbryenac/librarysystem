@extends('admin.layouts.master')

@section('title')
Book | Edit
@endsection

@section('contents')
<div class="page-wrap">
    <div class="page-head">
        <div>
            <div class="page-crumb">
                <a href="{{ route('dashboard') }}">Dashboard</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('book.index') }}">Books</a>
                <span aria-hidden="true">/</span>
                <span>Edit</span>
            </div>
            <h1 class="page-title">Edit Book</h1>
            <p class="page-sub">{{ $book->name }} &middot; ID {{ $book->id }}</p>
        </div>
        <a href="{{ request('return_to') === 'catalog3d' ? route('catalog3d') : route('book.index') }}" class="btn btn-secondary">
            <x-icon name="arrow-left" class="h-4 w-4" />
            {{ request('return_to') === 'catalog3d' ? 'Back to 3D Catalog' : 'Back to Books' }}
        </a>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Book Record</h2>
            @if($book->isBorrowed())
                <span class="badge badge-warning">Currently on loan</span>
            @elseif($book->is_active)
                <span class="badge badge-success">Available</span>
            @else
                <span class="badge badge-neutral">Not Available</span>
            @endif
        </div>

        <div class="card-body">
            <form method="POST" action="{{ route('book.update', $book->id) }}">
                @csrf
                @method('PUT')
                @if(request('return_to'))
                    <input type="hidden" name="return_to" value="{{ request('return_to') }}">
                @endif

                <p class="section-label">Book Details</p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="name" class="label">Book Name (Title)</label>
                        <input type="text" class="input" name="name" id="name" value="{{ old('name', $book->name) }}" required>
                        @error('name') <span class="error-text">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="author" class="label">Author</label>
                        <input type="text" class="input" name="author" id="author" value="{{ old('author', $book->author) }}" required>
                        @error('author') <span class="error-text">{{ $message }}</span> @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="isbn" class="label">ISBN</label>
                        <input type="text" class="input" name="isbn" id="isbn" value="{{ old('isbn', $book->isbn) }}">
                        @error('isbn') <span class="error-text">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="divider"></div>

                <p class="section-label">Inventory &amp; Categorization</p>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <label for="category_id" class="label">Category</label>
                        <select class="select" name="category_id" id="category_id" required>
                            <option value="">— Select Category —</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" {{ old('category_id', $book->category_id) == $category->id ? 'selected' : '' }}>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('category_id') <span class="error-text">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="copies" class="label">Copies in Collection</label>
                        <input type="number" class="input" name="copies" id="copies"
                            value="{{ old('copies', $book->copies) }}" min="1" max="999" required>
                        <span class="field-hint">
                            {{ $book->activeLoansCount() }} currently on loan &middot;
                            {{ $book->availableCopies() }} on the shelf
                        </span>
                        @error('copies') <span class="error-text">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="is_active" class="label">Availability Status</label>
                        <select class="select" name="is_active" id="is_active" required>
                            <option value="1" {{ (string) old('is_active', $book->is_active) === '1' ? 'selected' : '' }}>Available (Yes)</option>
                            <option value="0" {{ (string) old('is_active', $book->is_active) === '0' ? 'selected' : '' }}>Not Available (No)</option>
                        </select>
                        @error('is_active') <span class="error-text">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="mt-8 flex flex-wrap items-center justify-between gap-3">
                    <a href="{{ request('return_to') === 'catalog3d' ? route('catalog3d') : route('book.index') }}" class="btn btn-secondary">
                        <x-icon name="arrow-left" class="h-4 w-4" />
                        {{ request('return_to') === 'catalog3d' ? 'Back to 3D Catalog' : 'Back to Books' }}
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <x-icon name="check" class="h-4 w-4" />
                        Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
