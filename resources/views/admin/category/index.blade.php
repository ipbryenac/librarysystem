
@extends('admin.layouts.master')
@section('title')
Category | Index
@endsection

@section('contents')
<div class="main-content app-content">
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card custom-card">
                    <div class="card-header justify-content-between">
                        <div class="card-title">Category List</div>
                        <div class="prism-toggle">
                            <a class="btn btn-sm btn-primary-light" href="{{ route('category.create') }}">
                                Add New Category
                                <i data-lucide="<Plus />"></i>
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table text-nowrap">
                                <thead>
                                    <tr>
                                        <th scope="col">ID</th>
                                        <th scope="col">Name</th>
                                        <th scope="col">Availability</th>
                                        <th scope="col">Date Added</th>
                                        <th scope="col">Update at</th>
                                        <th scope="col">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($categories as $category)
                                    <tr>
                                        <!-- <th scope="row">
                                            <input class="form-check-input" type="checkbox" id="checkboxNoLabel1" value="" aria-label="...">
                                        </th> -->
                                        <td>{{ $category->id }}</td>
                                        <td>{{ $category->name}}</td>
                                        <td>{{ $category->is_active ? 'Available' : 'Not Available'}}</td>
                                        <td>{{ $category->date_added }}</td>
                                        <td>{{ $category->updated_at }}</td>
                                        <td>
                                            <div class="hstack gap-2 fs-15p">
                                                <a href="{{ route('category.edit', $category->id) }}"
                                                    class="btn btn-icon btn-sm btn-success">
                                                    <i class="ri-edit-line"></i>    
                                                </a>

                                                <form action="{{ route('category.destroy', $category->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this category?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    
                                                    <button type="submit" class="btn btn-icon btn-sm btn-danger fs-14 lh-1">
                                                    <i class="ri-delete-bin-5-line"></i>
                                                    </button>
                                            </form>
                                            </div>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>


    </div>

    @endsection