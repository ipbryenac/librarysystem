@extends('admin.layouts.master')

@section('title')
Library | Edit Transaction
@endsection

@section('contents')
<div class="main-content app-content">
    <div class="container-fluid">
        <div class="mt-2 card custom-card">
            <div class="card-header justify-content-between">
                <div class="card-title">Edit Transaction #{{ $transaction->txn_no }}</div>
            </div>
        </div>

        <div class="card-body">
            <form method="POST" action="{{ route('transaction.update', $transaction->id) }}">
                @csrf
                @method('PUT')

                <div class="row gy-4">
                    
                    <div class="col-xl-6 col-lg-6 col-md-6 col-sm-12">
                        <label for="txn_no" class="form-label">Transaction Number</label>
                        <input type="text" class="form-control" id="txn_no" value="{{ $transaction->txn_no }}" readonly>
                    </div>

                    <div class="col-xl-6 col-lg-6 col-md-6 col-sm-12"> 
                        <label for="by" class="form-label">Transaction By (Admin)</label>
                        <input type="text" class="form-control" id="by" value="{{ $transaction->by }}" readonly>
                    </div>

                    <div class="col-xl-6 col-lg-6 col-md-6 col-sm-12">
                        <label for="student_id" class="form-label">Student</label>
                        <select class="form-control" name="student_id" id="student_id" required>
                            <option value="">-- Select Student --</option>
                            @foreach($students as $student)
                                <option value="{{ $student->id }}" 
                                    {{ old('student_id', $transaction->student_id) == $student->id ? 'selected' : '' }}>
                                    {{ $student->student_id }}: {{ $student->lastname }}, {{ $student->firstname }}
                                </option>
                            @endforeach
                        </select>
                        @error('student_id') <span class="text-danger">{{ $message }}</span> @enderror
                    </div>

                    <div class="col-xl-6 col-lg-6 col-md-6 col-sm-12">
                        <label for="book_id" class="form-label">Book</label>
                        <select class="form-control" name="book_id" id="book_id" required>
                            <option value="">-- Select Book --</option>
                            @foreach($books as $book)
                                <option value="{{ $book->id }}" 
                                    {{ old('book_id', $transaction->book_id) == $book->id ? 'selected' : '' }}>
                                    {{ $book->id }}: {{ $book->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('book_id') <span class="text-danger">{{ $message }}</span> @enderror
                    </div>
                    
                    <div class="col-xl-6 col-lg-6 col-md-6 col-sm-12">
                        <label for="date_borrowed" class="form-label">Date Borrowed</label>
                        <input type="text" class="form-control" id="date_borrowed" value="{{ $transaction->date_borrowed }}" readonly>
                    </div>
                    
                    <div class="col-xl-6 col-lg-6 col-md-6 col-sm-12">
                        <label for="due_date" class="form-label">Due Date</label>
                        <input type="date" class="form-control" name="due_date" id="due_date" 
                            value="{{ old('due_date', \Carbon\Carbon::parse($transaction->due_date)->format('Y-m-d')) }}" required>
                        @error('due_date') <span class="text-danger">{{ $message }}</span> @enderror
                    </div>

                    <div class="col-xl-6 col-lg-6 col-md-6 col-sm-12">
                        <label for="date_added" class="form-label">Record Added</label>
                        <input type="text" class="form-control" id="date_added" value="{{ $transaction->date_added }}" readonly>
                    </div>
                    
                    @if ($transaction->return_date)
                    <div class="col-xl-6 col-lg-6 col-md-6 col-sm-12">
                        <label for="return_date" class="form-label">Return Date</label>
                        <input type="text" class="form-control" id="return_date" value="{{ $transaction->return_date }}" readonly>
                    </div>
                    @endif
                    
                </div>
                        <div class="mt-4 d-flex justify-content-between">
                        <a href="{{ route('transaction.index') }}" class="btn btn-secondary">
                            Back to Transactions
                        </a>

                        <button type="submit" class="btn btn-primary">
                            Save Changes
                        </button>
                            </div>
            </form>
        </div>
    </div>
</div>
@endsection