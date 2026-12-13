@extends('admin.layouts.master')
@section('title')
Category | Index
@endsection

@section('contents')
<div class="page-wrap">
    <div class="page-head">
        <div>
            <div class="page-crumb">
                <a href="{{ route('dashboard') }}">Dashboard</a>
                <span aria-hidden="true">/</span>
                <span>Categories</span>
            </div>
            <h1 class="page-title">Sections of the Library</h1>
            <p class="page-sub">How the collection is arranged across the shelves.</p>
        </div>
        <a class="btn btn-primary" href="{{ route('category.create') }}">
            <x-icon name="plus" class="h-4 w-4" />
            Add New Category
        </a>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Category List</h2>
                <p class="card-subtitle">{{ $categories->count() }} {{ Str::plural('section', $categories->count()) }}</p>
            </div>
        </div>

        <div class="card-body">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">ID</th>
                            <th scope="col">Name</th>
                            <th scope="col">Availability</th>
                            <th scope="col">Date Added</th>
                            <th scope="col">Updated At</th>
                            <th scope="col" class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($categories as $category)
                            <tr>
                                <td class="text-walnut-400 dark:text-walnut-300">{{ $category->id }}</td>
                                <td class="cell-strong">{{ $category->name }}</td>
                                <td>
                                    @if($category->is_active)
                                        <span class="badge badge-success">Available</span>
                                    @else
                                        <span class="badge badge-neutral">Not Available</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap text-xs text-walnut-400 dark:text-walnut-300">{{ $category->date_added }}</td>
                                <td class="whitespace-nowrap text-xs text-walnut-400 dark:text-walnut-300">{{ $category->updated_at }}</td>
                                <td>
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a href="{{ route('category.edit', $category->id) }}"
                                            class="btn btn-secondary btn-icon" title="Edit Category" aria-label="Edit {{ $category->name }}">
                                            <x-icon name="pencil" class="h-4 w-4" />
                                        </a>

                                        <form action="{{ route('category.destroy', $category->id) }}" method="POST" data-confirm="Are you sure you want to delete this category?" data-confirm-ok="Delete">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-icon" title="Delete Category" aria-label="Delete {{ $category->name }}">
                                                <x-icon name="trash" class="h-4 w-4" />
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-10 text-center text-walnut-400 dark:text-walnut-300">
                                    <x-icon name="tag" class="mx-auto mb-2 h-8 w-8 opacity-40" />
                                    No categories yet.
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
