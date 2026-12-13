@extends('admin.layouts.master')

@section('title')
Library | Edit Transaction
@endsection

@section('contents')
<div class="page-wrap">
    <div class="page-head">
        <div>
            <div class="page-crumb">
                <a href="{{ route('dashboard') }}">Dashboard</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('transaction.index') }}">Transactions</a>
                <span aria-hidden="true">/</span>
                <span>Edit</span>
            </div>
            <h1 class="page-title">Edit Transaction #{{ $transaction->txn_no }}</h1>
            <p class="page-sub">Adjust the borrower, volume or due date of this loan.</p>
        </div>
        <a href="{{ route('transaction.index') }}" class="btn btn-secondary">
            <x-icon name="arrow-left" class="h-4 w-4" />
            Back to Transactions
        </a>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Loan Record</h2>
            @if($transaction->status === 'Returned')
                <span class="badge badge-success">Returned</span>
            @elseif($transaction->status === 'Overdue')
                <span class="badge badge-danger">Overdue</span>
            @else
                <span class="badge badge-warning">Borrowed</span>
            @endif
        </div>

        <div class="card-body">
            <form method="POST" action="{{ route('transaction.update', $transaction->id) }}">
                @csrf
                @method('PUT')

                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <label for="txn_no" class="label">Transaction Number</label>
                        <input type="text" class="input bg-parchment-100/60 dark:bg-walnut-950/60" id="txn_no" value="{{ $transaction->txn_no }}" readonly>
                    </div>

                    <div>
                        <label for="by" class="label">Transaction By (Admin)</label>
                        <input type="text" class="input bg-parchment-100/60 dark:bg-walnut-950/60" id="by" value="{{ $transaction->by }}" readonly>
                    </div>

                    <div>
                        <label for="student_id" class="label">Student</label>
                        <select class="select" name="student_id" id="student_id" required>
                            <option value="">— Select Student —</option>
                            @foreach($students as $student)
                                <option value="{{ $student->id }}"
                                    {{ old('student_id', $transaction->student_id) == $student->id ? 'selected' : '' }}>
                                    {{ $student->student_id }}: {{ $student->lastname }}, {{ $student->firstname }}
                                </option>
                            @endforeach
                        </select>
                        @error('student_id') <span class="error-text">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="book_id" class="label">Book</label>
                        <select class="select" name="book_id" id="book_id" required>
                            <option value="">— Select Book —</option>
                            @foreach($books as $book)
                                <option value="{{ $book->id }}"
                                    {{ old('book_id', $transaction->book_id) == $book->id ? 'selected' : '' }}>
                                    {{ $book->id }}: {{ $book->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('book_id') <span class="error-text">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="date_borrowed" class="label">Date Borrowed</label>
                        <input type="text" class="input bg-parchment-100/60 dark:bg-walnut-950/60" id="date_borrowed" value="{{ $transaction->date_borrowed }}" readonly>
                    </div>

                    <div>
                        <label for="due_date" class="label">Due Date</label>
                        <input type="date" class="input" name="due_date" id="due_date"
                            value="{{ old('due_date', \Carbon\Carbon::parse($transaction->due_date)->format('Y-m-d')) }}" required>
                        @error('due_date') <span class="error-text">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="date_added" class="label">Record Added</label>
                        <input type="text" class="input bg-parchment-100/60 dark:bg-walnut-950/60" id="date_added" value="{{ $transaction->date_added }}" readonly>
                    </div>

                    @if ($transaction->return_date)
                        <div>
                            <label for="return_date" class="label">Return Date</label>
                            <input type="text" class="input bg-parchment-100/60 dark:bg-walnut-950/60" id="return_date" value="{{ $transaction->return_date }}" readonly>
                        </div>
                    @endif
                </div>

                <div class="mt-8 flex flex-wrap items-center justify-between gap-3">
                    <a href="{{ route('transaction.index') }}" class="btn btn-secondary">
                        <x-icon name="arrow-left" class="h-4 w-4" />
                        Back to Transactions
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <x-icon name="check" class="h-4 w-4" />
                        Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
