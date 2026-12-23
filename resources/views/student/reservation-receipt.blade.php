<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1">
            <h1 class="font-serif text-2xl font-semibold leading-tight text-ink dark:text-parchment-50">
                Checkout Receipt
            </h1>
            <p class="text-sm text-walnut-500 dark:text-walnut-200">
                Transaction {{ $reservation->transaction->txn_no }}. Keep this receipt for your records. Present the book at the desk on or before the due date.
            </p>
        </div>
    </x-slot>

<div class="py-8">
    <div class="mx-auto max-w-xl">
        @if(session('success'))
            <div class="mb-6 alert alert-success" role="status">
                <x-icon name="check" class="mt-0.5 h-4 w-4 shrink-0" />
                <span>{{ session('success') }}</span>
            </div>
        @endif

        <article class="receipt-card" id="receipt-content">
            <header>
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

            <dl class="grid grid-cols-2 gap-x-6 gap-y-3 text-sm">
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

                <div>
                    <dt class="text-walnut-500 dark:text-walnut-300">Checked Out</dt>
                    <dd>{{ $reservation->transaction->date_borrowed?->format('M d, Y h:i A') }}</dd>
                </div>
                <div>
                    <dt class="text-walnut-500 dark:text-walnut-300">Processed By</dt>
                    <dd>{{ $reservation->transaction->by }}</dd>
                </div>

                <div class="col-span-2">
                    <dt class="text-walnut-500 dark:text-walnut-300">Due Date</dt>
                    <dd class="cell-strong font-serif text-lg text-burgundy-700 dark:text-burgundy-300">{{ $reservation->transaction->due_date?->format('M d, Y') }}</dd>
                </div>

                <div class="col-span-2">
                    <dt class="text-walnut-500 dark:text-walnut-300">How to Return</dt>
                    <dd class="text-walnut-600 dark:text-walnut-200">
                        Bring this book to the library desk on or before <strong>{{ $reservation->transaction->due_date?->format('M d, Y') }}</strong>.
                        The librarian will mark it returned in the register. Overdue loans are charged ₱{{ number_format(\App\Models\Transaction::FINE_PER_DAY, 2) }} per day.
                    </dd>
                </div>
            </dl>

            <footer class="mt-6 pt-4 border-t border-parchment-300 dark:border-walnut-700">
                <div class="flex flex-col sm:flex-row items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <x-icon name="info" class="h-5 w-5 text-walnut-500 dark:text-walnut-400 shrink-0" />
                        <span class="text-xs text-walnut-500 dark:text-walnut-300">
                            Keep this receipt until the book is returned.
                        </span>
                    </div>
                    <div class="text-xs text-walnut-500 dark:text-walnut-300 font-mono">
                        TXN: {{ $reservation->transaction->txn_no }} · RSV: {{ $reservation->res_no }}
                    </div>
                </div>
            </footer>
        </article>

        <div class="mt-6 flex flex-wrap items-center justify-end gap-3 no-print">
            <button type="button" onclick="window.print()" class="btn btn-primary">
                <x-icon name="printer" class="h-4 w-4" />
                Print Receipt
            </button>
            <a href="{{ route('student.dashboard') }}" class="btn btn-secondary">Back to Dashboard</a>
        </div>
    </div>
</div>
</x-app-layout>
