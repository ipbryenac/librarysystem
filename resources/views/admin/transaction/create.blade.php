@extends('admin.layouts.master')

@section('title')
Library | Add Transactions
@endsection

@section('contents')
<div class="main-content app-content">
    <div class="container-fluid">
        <div class="mt-2 card custom-card">
            <div class="card-header justify-content-between">
                <div class="card-title">Transact</div>
            </div>
        </div>

            <div class="card-body">
                <form method="POST" action="{{ route('transaction.store') }}">
                    @csrf
                    <div class="row gy-4">
        
                    <!-- Student ID -->
                <div class="col-xl-6 col-lg-6 col-md-6 col-sm-12">
                        <label for="student_id" class="form-label">Student ID</label>
                        <select class="form-control" name="student_id" id="student_id" required>
                            <option value="">-- Select Student --</option>
                            @foreach($students as $student)
                                <option value="{{ $student->id }}" {{ old('student_id') == $student->id ? 'selected' : '' }}>
                                    {{ $student->student_id }}: {{ $student->lastname }}, {{ $student->firstname }}
                                </option>
                            @endforeach
                        </select>
                        @error('student_id') <span class="text-danger">{{ $message }}</span> @enderror
                    </div>

                        <!-- Book ID -->
                <div class="col-xl-6 col-lg-6 col-md-6 col-sm-12">
                        <label for="book_id" class="form-label">Book ID</label>
                        <select class="form-control" name="book_id" id="book_id" required>
                            <option value="">-- Select Book --</option>
                            @foreach($books as $book)
                                <option value="{{ $book->id }}" {{ old('book_id') == $book->id ? 'selected' : '' }}>
                                    {{ $book->id }}: {{ $book->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('book_id') <span class="text-danger">{{ $message }}</span> @enderror
                    </div>
                    </div>
                        <div class="mt-4 d-flex justify-content-between">
                        <a href="{{ route('transaction.index') }}" class="btn btn-secondary">
                            Back to Transactions
                        </a>

                        <button type="submit" class="btn btn-primary">
                            Save Transaction
                        </button>
                    </div>
                </form>
            </div>
        </div>
</div>
</div>
@endsection