@extends('admin.layouts.master')

@section('title')
Category | Edit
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
                <span>Edit</span>
            </div>
            <h1 class="page-title">Edit Category</h1>
            <p class="page-sub">{{ $category->name }} &middot; ID {{ $category->id }}</p>
        </div>
        <a href="{{ route('category.index') }}" class="btn btn-secondary">
            <x-icon name="arrow-left" class="h-4 w-4" />
            Back to List
        </a>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Category Record</h2>
        </div>

        <div class="card-body">
            <form method="POST" action="{{ route('category.update', $category->id) }}">
                @csrf
                @method('PUT')

                <div class="max-w-md">
                    <label for="name" class="label">Category Name</label>
                    <input type="text" class="input" name="name" id="name" value="{{ old('name', $category->name) }}" required>
                    @error('name') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="mt-8 flex flex-wrap items-center gap-2">
                    <button type="submit" class="btn btn-primary">
                        <x-icon name="check" class="h-4 w-4" />
                        Save Changes
                    </button>
                    <a href="{{ route('category.index') }}" class="btn btn-secondary">Back to List</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
