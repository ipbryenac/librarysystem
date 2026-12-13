@extends('admin.layouts.master')

@section('title')
Library | Add Transactions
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
                <span>Create</span>
            </div>
            <h1 class="page-title">Create Borrow Transaction</h1>
            <p class="page-sub">Check a volume out to a registered borrower.</p>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Loan Record</h2>
        </div>

        <div class="card-body">
            @if($books->isEmpty())
                <div class="alert alert-warning mb-5">
                    <x-icon name="alert" class="mt-0.5 h-4 w-4 shrink-0" />
                    <span>No available books to borrow right now. All active books are currently checked out.</span>
                </div>
            @endif

            <form method="POST" action="{{ route('transaction.store') }}">
                @csrf

                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <label for="student_id" class="label">Student</label>
                        <select class="select" name="student_id" id="student_id" required>
                            <option value="">— Select Student —</option>
                            @foreach($students as $student)
                                <option value="{{ $student->id }}" {{ old('student_id') == $student->id ? 'selected' : '' }}>
                                    {{ $student->student_id }}: {{ $student->lastname }}, {{ $student->firstname }}
                                </option>
                            @endforeach
                        </select>
                        @error('student_id') <span class="error-text">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="book_id" class="label">Available Book</label>
                        <select class="select" name="book_id" id="book_id" required>
                            <option value="">— Select Book —</option>
                            @foreach($books as $book)
                                <option value="{{ $book->id }}" {{ old('book_id') == $book->id ? 'selected' : '' }}>
                                    {{ $book->name }} ({{ $book->author }}) — {{ $book->availableCopies() }} of {{ $book->copies }} on the shelf
                                </option>
                            @endforeach
                        </select>
                        @error('book_id') <span class="error-text">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="due_date" class="label">Due Date</label>
                        <input type="date" class="input" name="due_date" id="due_date"
                            value="{{ old('due_date', now()->addDays(14)->format('Y-m-d')) }}"
                            min="{{ now()->format('Y-m-d') }}">
                        @error('due_date') <span class="error-text">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="mt-8 flex flex-wrap items-center justify-between gap-3">
                    <a href="{{ route('transaction.index') }}" class="btn btn-secondary">
                        <x-icon name="arrow-left" class="h-4 w-4" />
                        Back to Transactions
                    </a>
                    <button type="submit" class="btn btn-primary" {{ $books->isEmpty() ? 'disabled' : '' }}>
                        <x-icon name="check" class="h-4 w-4" />
                        Save Transaction
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
