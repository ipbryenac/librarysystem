@extends('admin.layouts.master')

@section('title')
Library | Add Books
@endsection

@section('contents')
<div class="main-content app-content">
    <div class="container-fluid">
        <div class="card custom-card">
            <div class="card-header">
                <h4 class="card-title">📚 Add New Book to Inventory</h4>
            </div>
            
            <div class="card-body">
                <form method="POST" action="{{ route('book.store') }}">
                    @csrf

                    <h5 class="mb-3 text-primary">Book Details</h5>
                    <div class="row gy-4 mb-4">
                        
                        <div class="col-md-6">
                            <label for="name" class="form-label">Book Name (Title)</label>
                            <input type="text" class="form-control" name="name" id="name" value="{{ old('name') }}" required>
                            @error('name') <span class="text-danger">{{ $message }}</span> @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="author" class="form-label">Author</label>
                            <input type="text" class="form-control" name="author" id="author" value="{{ old('author') }}" required>
                            @error('author') <span class="text-danger">{{ $message }}</span> @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="isbn" class="form-label">ISBN</label>
                            <input type="text" class="form-control" name="isbn" id="isbn" value="{{ old('isbn') }}" readonly>
                            <p class="text-muted mt-1 small">Generated upon saving.</p>
                            @error('isbn') <span class="text-danger">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <hr>

                    <h5 class="mb-3 text-primary">Inventory & Categorization</h5>

                        <div class="col-md-4">
                            <label for="category_id" class="form-label">Category</label>
                            <select class="form-control" name="category_id" id="category_id" required>
                                <option value="">-- Select Category --</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}" {{ old('category_id') == $category->id ? 'selected' : '' }}>
                                        {{ $category->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('category_id') <span class="text-danger">{{ $message }}</span> @enderror
                        </div>

                        <div class="col-md-4">
                            <label for="is_active" class="form-label">Availability Status</label>
                            <select class="form-control" name="is_active" id="is_active" required>
                                <option value="1" {{ old('is_active', '1') == '1' ? 'selected' : '' }}>Available Online (Yes)</option>
                                <option value="0" {{ old('is_active') == '0' ? 'selected' : '' }}>Not Available Online (No)</option>
                            </select>
                        </div>
                    </div>

                    <div class="mt-4 d-flex justify-content-between">
                        <a href="{{ route('book.index') }}" class="btn btn-secondary">
                            Back to Books
                        </a>
                        <button type="submit" class="btn btn-primary">Save Book</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection