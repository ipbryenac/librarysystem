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
            <p class="page-sub">Correct the borrower, volume, due date or loan status.</p>
        </div>
        <a href="{{ route('transaction.index') }}" class="btn btn-secondary">
            <x-icon name="arrow-left" class="h-4 w-4" />
            Back to Transactions
        </a>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Loan Record</h2>
                <p class="card-subtitle">
                    Recorded by {{ $transaction->by }} on
                    {{ \Carbon\Carbon::parse($transaction->date_added)->format('j M Y, g:i A') }}
                    · borrowed {{ \Carbon\Carbon::parse($transaction->date_borrowed)->format('j M Y, g:i A') }}
                </p>
            </div>
            @if($transaction->status === 'Returned')
                <span class="badge badge-success">Returned</span>
            @elseif($transaction->status === 'Overdue')
                <span class="badge badge-danger">Overdue</span>
            @else
                <span class="badge badge-warning">Borrowed</span>
            @endif
        </div>

        <div class="card-body">
            <form method="POST" action="{{ route('transaction.update', $transaction->id) }}"
                x-data="{ status: @js(old('status', $transaction->isReturned() ? 'returned' : 'borrowed')) }">
                @csrf
                @method('PUT')

                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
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
                        <label for="due_date" class="label">Due Date</label>
                        <input type="date" class="input" name="due_date" id="due_date"
                            value="{{ old('due_date', \Carbon\Carbon::parse($transaction->due_date)->format('Y-m-d')) }}" required>
                        @error('due_date') <span class="error-text">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="status" class="label">Loan Status</label>
                        <select class="select" name="status" id="status" x-model="status" required>
                            <option value="borrowed" {{ old('status', $transaction->isReturned() ? 'returned' : 'borrowed') === 'borrowed' ? 'selected' : '' }}>Borrowed — still out</option>
                            <option value="returned" {{ old('status', $transaction->isReturned() ? 'returned' : 'borrowed') === 'returned' ? 'selected' : '' }}>Returned — checked back in</option>
                        </select>
                        <span class="field-hint">Set to Borrowed to undo an accidental return. Overdue is worked out from the due date.</span>
                        @error('status') <span class="error-text">{{ $message }}</span> @enderror
                    </div>

                    <div x-show="status === 'returned'" x-cloak>
                        <label for="return_date" class="label">Return Date</label>
                        <input type="date" class="input" name="return_date" id="return_date"
                            x-bind:disabled="status !== 'returned'"
                            value="{{ old('return_date', $transaction->return_date ? \Carbon\Carbon::parse($transaction->return_date)->format('Y-m-d') : now()->format('Y-m-d')) }}">
                        @error('return_date') <span class="error-text">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="mt-8 flex justify-end">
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
