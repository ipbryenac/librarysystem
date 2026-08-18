@extends('admin.layouts.master')
@section('title')
Book | Index
@endsection

@section('contents')
<div class="main-content app-content">
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card custom-card">
                    <div class="card-header justify-content-between">
                        <div class="card-title">List of Books</div>
                        <div class="prism-toggle">
                            <a class="btn btn-sm btn-primary-light" href="{{ route('book.create') }}">
                                Add New Book
                                <i class="ri-code-line ms-2 d-inline-block align-middle"></i>
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table text-nowrap">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th scope="col">Name</th>
                                        <th scope="col">Author</th>
                                        <th scope="col">Category</th>
                                        <th scope="col">Availability</th>
                                        <th scope="col">ISBN</th>
                                        <th scope="col">Date Added</th>
                                        <th scope="col">Update at</th>
                                        <th scope="col">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($books as $book)
                                    <tr>
                                        <!-- <th scope="row">
                                            <input class="form-check-input" type="checkbox" id="checkboxNoLabel1" value="" aria-label="...">
                                        </th> -->
                                        <td>{{ $book->id }}</td>
                                        <td>{{ $book->name}}</td>
                                        <td>{{ $book->author }}</td>
                                        <td>{{ $book->category->name ?? 'N/A' }}<!--Show Category Name--></td>
                                        <td>{{ $book->is_active ? 'Available' : 'Not Available' }}</td>
                                        <td>{{ $book->isbn }}</td>
                                        <td>{{ $book->date_added }}</td>
                                        <td>{{ $book->updated_at }}</td>
                                        <td>
                                            <div class="hstack gap-2 fs-15p">
                                                <a href="{{ route('book.edit', $book->id) }}"
                                                    class="btn btn-icon btn-sm btn-success">
                                                    <i class="ri-edit-line"></i>    
                                                </a>

                                                <form action="{{ route('book.destroy', $book->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this book?');">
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