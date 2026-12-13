@extends('admin.layouts.master')

@section('title')
Library | Create Category
@endsection

@section('contents')
<div class="page-wrap">
    <div class="page-head">
        <div>
            <div class="page-crumb">
                <a href="{{ route('dashboard') }}">Dashboard</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('category.index') }}">Categories</a>
                <span aria-hidden="true">/</span>
                <span>Create</span>
            </div>
            <h1 class="page-title">Create New Category</h1>
            <p class="page-sub">Name a new section of the library.</p>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Category Record</h2>
        </div>

        <div class="card-body">
            <form method="POST" action="{{ route('category.store') }}">
                @csrf
                @if(request('return_to'))
                    <input type="hidden" name="return_to" value="{{ request('return_to') }}">
                @endif

                <div class="max-w-md">
                    <label for="name" class="label">Category Name</label>
                    <input type="text" class="input" name="name" id="name" value="{{ old('name') }}" required>
                    @error('name') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="mt-8 flex flex-wrap items-center gap-2">
                    <button type="submit" class="btn btn-primary">
                        <x-icon name="check" class="h-4 w-4" />
                        Save Category
                    </button>
                    <a href="{{ request('return_to') === 'catalog3d' ? route('catalog3d') : route('category.index') }}" class="btn btn-secondary">
                        {{ request('return_to') === 'catalog3d' ? 'Back to 3D Catalog' : 'Back to List' }}
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
