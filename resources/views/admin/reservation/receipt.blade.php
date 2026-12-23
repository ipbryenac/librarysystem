@extends('admin.layouts.master')

@section('title')
Checkout Receipt | {{ $reservation->res_no }}
@endsection

@section('contents')
<div class="page-wrap">
    <div class="page-head">
        <div>
            <nav class="page-crumb" aria-label="Breadcrumb">
                <a href="{{ route('dashboard') }}">Dashboard</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('reservation.index') }}">Reservations</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">Receipt {{ $reservation->transaction->txn_no ?? 'N/A' }}</span>
            </nav>
            <h1 class="page-title">Checkout Receipt</h1>
            <p class="page-sub">Final loan confirmation for {{ $reservation->student->firstname }} {{ $reservation->student->lastname }}</p>
        </div>
    </div>

    <div class="mx-auto max-w-xl">
        <!-- Printable Receipt -->
        <article class="receipt-card" id="receipt-content">
            <header class="receipt-header">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-walnut-500 dark:text-walnut-300">
                            Keats' Library Collection
                        </p>
                        <h2 class="font-serif text-xl font-semibold text-ink dark:text-parchment-50">Checkout Receipt</h2>
                    </div>
                    <x-icon name="book" class="h-10 w-10 text-brass-600 dark:text-brass-400 opacity-50" />
                </div>
                <div class="receipt-rule" aria-hidden="true"></div>
            </header>

            <dl class="receipt-body grid grid-cols-2 gap-x-6 gap-y-3 text-sm">
                <div>
                    <dt class="text-walnut-500 dark:text-walnut-300">Transaction No.</dt>
                    <dd class="cell-strong font-mono">{{ $reservation->transaction->txn_no }}</dd>
                </div>
                <div>
                    <dt class="text-walnut-500 dark:text-walnut-300">Reservation No.</dt>
                    <dd class="font-mono">{{ $reservation->res_no }}</dd>
                </div>

                <div>
                    <dt class="text-walnut-500 dark:text-walnut-300">Student</dt>
                    <dd class="cell-strong">{{ $reservation->student->firstname }} {{ $reservation->student->lastname }}</dd>
                </div>
                <div>
                    <dt class="text-walnut-500 dark:text-walnut-300">Student ID</dt>
                    <dd>{{ $reservation->student->student_id }}</dd>
                </div>

                <div>
                    <dt class="text-walnut-500 dark:text-walnut-300">Course / Year</dt>
                    <dd>{{ $reservation->student->course ?: 'Not recorded' }}@if($reservation->student->year_level), Year {{ $reservation->student->year_level }}@endif</dd>
                </div>
                <div>
                    <dt class="text-walnut-500 dark:text-walnut-300">Checked Out</dt>
                    <dd>{{ $reservation->transaction->date_borrowed?->format('M d, Y h:i A') }}</dd>
                </div>

                <div>
                    <dt class="text-walnut-500 dark:text-walnut-300">Book</dt>
                    <dd class="cell-strong">{{ $reservation->book->name }}</dd>
                </div>
                <div>
                    <dt class="text-walnut-500 dark:text-walnut-300">Author</dt>
                    <dd>{{ $reservation->book->author }}</dd>
                </div>

                <div>
                    <dt class="text-walnut-500 dark:text-walnut-300">ISBN</dt>
                    <dd class="font-mono">{{ $reservation->book->isbn ?: 'No ISBN' }}</dd>
                </div>
                <div>
                    <dt class="text-walnut-500 dark:text-walnut-300">Category</dt>
                    <dd>{{ $reservation->book->category->name ?? 'Uncategorized' }}</dd>
                </div>

                <div class="col-span-2">
                    <dt class="text-walnut-500 dark:text-walnut-300">Due Date</dt>
                    <dd class="cell-strong font-serif text-lg text-burgundy-700 dark:text-burgundy-300">{{ $reservation->transaction->due_date?->format('M d, Y') }}</dd>
                </div>

                <div class="col-span-2">
                    <dt class="text-walnut-500 dark:text-walnut-300">Return By</dt>
                    <dd class="text-walnut-600 dark:text-walnut-200">
                        Present this book at the library desk on or before the due date.
                        Overdue loans are charged ₱{{ number_format(\App\Models\Transaction::FINE_PER_DAY, 2) }} per day.
                    </dd>
                </div>

                <div>
                    <dt class="text-walnut-500 dark:text-walnut-300">Processed By</dt>
                    <dd>{{ $reservation->transaction->by }}</dd>
                </div>
                <div>
                    <dt class="text-walnut-500 dark:text-walnut-300">Generated</dt>
                    <dd>{{ now()->format('M d, Y h:i A') }}</dd>
                </div>
            </dl>

            <footer class="receipt-footer mt-6 pt-4 border-t border-parchment-300 dark:border-walnut-700">
                <div class="flex flex-col sm:flex-row items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <x-icon name="info" class="h-5 w-5 text-walnut-500 dark:text-walnut-400 shrink-0" />
                        <span class="text-xs text-walnut-500 dark:text-walnut-300">
                            Keep this receipt for your records. Present it when returning the book.
                        </span>
                    </div>
                    <div class="text-xs text-walnut-500 dark:text-walnut-300 font-mono">
                        TXN: {{ $reservation->transaction->txn_no }} · RSV: {{ $reservation->res_no }}
                    </div>
                </div>
            </footer>
        </article>

        <!-- Action Buttons (hidden on print) -->
        <div class="mt-6 flex flex-wrap items-center justify-end gap-3 no-print">
            <button type="button" onclick="window.print()" class="btn btn-primary">
                <x-icon name="printer" class="h-4 w-4" />
                Print Receipt
            </button>
            <a href="{{ route('reservation.index') }}" class="btn btn-secondary">Back to Reservations</a>
            <a href="{{ route('transaction.index') }}" class="btn btn-ghost">View Transaction Register</a>
        </div>
    </div>
</div>
@endsection
