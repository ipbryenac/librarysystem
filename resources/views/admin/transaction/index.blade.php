@extends('admin.layouts.master')
@section('title')
Transactions | Index
@endsection

@section('contents')
<div class="page-wrap">
    <div class="page-head">
        <div>
            <div class="page-crumb">
                <a href="{{ route('dashboard') }}">Dashboard</a>
                <span aria-hidden="true">/</span>
                <span>Transactions</span>
            </div>
            <h1 class="page-title">Borrowing Register</h1>
            <p class="page-sub">Every loan drawn from and returned to the collection.</p>
        </div>
        <a class="btn btn-primary" href="{{ route('transaction.create') }}">
            <x-icon name="plus" class="h-4 w-4" />
            Add New Transaction
        </a>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">List of Transactions</h2>
                <p class="card-subtitle">{{ $transactions->count() }} {{ Str::plural('record', $transactions->count()) }}</p>
            </div>

            <form method="GET" action="{{ route('transaction.index') }}" class="flex flex-wrap items-center gap-2">
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-walnut-300 dark:text-walnut-500">
                        <x-icon name="search" class="h-4 w-4" />
                    </span>
                    <input type="text" name="search" class="input w-56 pl-9 sm:w-64" placeholder="Search TXN, student, book…" value="{{ $search ?? '' }}">
                </div>
                <select name="status" class="select w-auto">
                    <option value="all" {{ ($status ?? 'all') === 'all' ? 'selected' : '' }}>All Statuses</option>
                    <option value="borrowed" {{ ($status ?? '') === 'borrowed' ? 'selected' : '' }}>Borrowed</option>
                    <option value="overdue" {{ ($status ?? '') === 'overdue' ? 'selected' : '' }}>Overdue</option>
                    <option value="returned" {{ ($status ?? '') === 'returned' ? 'selected' : '' }}>Returned</option>
                </select>
                <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
                @if(!empty($search) || (($status ?? 'all') !== 'all'))
                    <a href="{{ route('transaction.index') }}" class="btn btn-ghost btn-sm">Reset</a>
                @endif
            </form>
        </div>

        <div class="card-body">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th scope="col">Transaction Number</th>
                            <th scope="col">Student Name</th>
                            <th scope="col">Book Title</th>
                            <th scope="col">Processed By</th>
                            <th scope="col">Date Borrowed</th>
                            <th scope="col">Due Date</th>
                            <th scope="col">Return Date</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transactions as $transaction)
                            <tr>
                                <td class="text-walnut-400 dark:text-walnut-300">{{ $transaction->id }}</td>
                                <td class="cell-strong whitespace-nowrap">{{ $transaction->txn_no }}</td>
                                <td>{{ $transaction->student ? $transaction->student->firstname . ' ' . $transaction->student->lastname : 'N/A' }}</td>
                                <td>{{ $transaction->book->name ?? 'Archived Book' }}</td>
                                <td>{{ $transaction->by }}</td>
                                <td class="whitespace-nowrap text-xs">{{ $transaction->date_borrowed?->format('Y-m-d H:i') ?? $transaction->date_borrowed }}</td>
                                <td class="whitespace-nowrap text-xs">{{ $transaction->due_date?->format('Y-m-d') ?? $transaction->due_date }}</td>
                                <td class="whitespace-nowrap text-xs">{{ $transaction->return_date?->format('Y-m-d H:i') ?? '—' }}</td>
                                <td>
                                    @if($transaction->status === 'Returned')
                                        <span class="badge badge-success">Returned</span>
                                    @elseif($transaction->status === 'Overdue')
                                        <span class="badge badge-danger">Overdue</span>
                                    @else
                                        <span class="badge badge-warning">Borrowed</span>
                                    @endif
                                    @if($transaction->fineAmount() > 0)
                                        <span class="mt-1 block text-xs font-semibold text-burgundy-600 dark:text-burgundy-400">
                                            Fine {{ $transaction->formattedFine() }} ({{ $transaction->overdueDays() }} {{ Str::plural('day', $transaction->overdueDays()) }} overdue)
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <div class="flex items-center justify-end gap-1.5">
                                        @if(!$transaction->isReturned())
                                            <form action="{{ route('transaction.return', $transaction->id) }}" method="POST" data-confirm="Mark this book as returned?" data-confirm-ok="Mark returned">
                                                @csrf
                                                <button type="submit" class="btn btn-soft-success btn-sm" title="Mark as Returned">
                                                    <x-icon name="check" class="h-3.5 w-3.5" />
                                                    Return
                                                </button>
                                            </form>
                                        @endif

                                        <a href="{{ route('transaction.edit', $transaction->id) }}"
                                            class="btn btn-secondary btn-icon" title="Edit Transaction" aria-label="Edit transaction {{ $transaction->txn_no }}">
                                            <x-icon name="pencil" class="h-4 w-4" />
                                        </a>

                                        @if($transaction->isReturned())
                                            <form action="{{ route('transaction.destroy', $transaction->id) }}" method="POST" data-confirm="Are you sure you want to delete this transaction?" data-confirm-ok="Delete">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-icon" title="Delete Transaction" aria-label="Delete transaction {{ $transaction->txn_no }}">
                                                    <x-icon name="trash" class="h-4 w-4" />
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="py-10 text-center text-walnut-400 dark:text-walnut-300">
                                    <x-icon name="swap" class="mx-auto mb-2 h-8 w-8 opacity-40" />
                                    No transactions found.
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
