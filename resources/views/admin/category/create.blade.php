@extends('admin.layouts.master')

@section('title')
Library | Create Category
@endsection

@section('contents')
<div class="main-content app-content">
    <div class="container-fluid">
        <div class="card custom-card">
            <div class="card-header">
                <h4 class="card-title">🏷️ Create New Category</h4>
            </div>
            
            <div class="card-body">
                <form method="POST" action="{{ route('category.store')}}">
                    @csrf
                    
                    <div class="row gy-4">
                        <div class="col-md-6">
                            <label for="name" class="form-label">Category Name</label>
                            <input type="text" class="form-control" name="name" id="name" value="{{ old('name') }}" required>
                            @error('name') <span class="text-danger mt-1 d-block">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="mt-4 d-flex justify-content-start">
                        <button type="submit" class="btn btn-primary">Save Category</button>
                        <a href="{{ route('category.index') }}" class="btn btn-secondary ms-2">Back to List</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection