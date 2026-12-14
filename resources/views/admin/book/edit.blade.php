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
            <div>
                <h2 class="card-title">Book Record</h2>
                @if ($book->activeLoansCount() > 0)
                    <p class="card-subtitle">
                        {{ $book->activeLoansCount() }} on loan &middot; {{ $book->availableCopies() }} on the shelf
                    </p>
                @endif
            </div>
            @if($book->isBorrowed())
                <span class="badge badge-warning">Currently on loan</span>
            @elseif($book->is_active)
                <span class="badge badge-success">Available</span>
            @else
                <span class="badge badge-neutral">Not Available</span>
            @endif
        </div>

        <div class="card-body">
            <form method="POST" action="{{ route('book.update', $book->id) }}" data-book-form>
                @csrf
                @method('PUT')
                @if(request('return_to'))
                    <input type="hidden" name="return_to" value="{{ request('return_to') }}">
                @endif

                <x-book-fields :book="$book" :categories="$categories" />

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

@push('scripts')
    @vite('resources/js/book-scan.js')
@endpush
