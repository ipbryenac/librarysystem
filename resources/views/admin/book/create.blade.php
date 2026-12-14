@extends('admin.layouts.master')

@section('title')
Library | Add Books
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
                <span>Add</span>
            </div>
            <h1 class="page-title">Add New Book to Inventory</h1>
            <p class="page-sub">Scan the ISBN to fill the details, or catalog the volume by hand.</p>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Book Record</h2>
        </div>

        <div class="card-body">
            <form method="POST" action="{{ route('book.store') }}" data-book-form>
                @csrf
                @if(request('return_to'))
                    <input type="hidden" name="return_to" value="{{ request('return_to') }}">
                @endif

                <x-book-fields :categories="$categories" />

                <div class="mt-8 flex flex-wrap items-center justify-between gap-3">
                    <a href="{{ request('return_to') === 'catalog3d' ? route('catalog3d') : route('book.index') }}" class="btn btn-secondary">
                        <x-icon name="arrow-left" class="h-4 w-4" />
                        {{ request('return_to') === 'catalog3d' ? 'Back to 3D Catalog' : 'Back to Books' }}
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <x-icon name="check" class="h-4 w-4" />
                        Save Book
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
