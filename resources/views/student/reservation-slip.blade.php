<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1">
            <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-walnut-400 dark:text-walnut-300">
                Student Portal
            </p>
            <h2 class="font-serif text-2xl font-semibold leading-tight text-ink dark:text-parchment-50">
                Claim Slip — {{ $reservation->res_no }}
            </h2>
            <p class="text-sm text-walnut-500 dark:text-walnut-200">
                Present this slip at the library desk. A librarian will scan the QR code to check the book out.
            </p>
        </div>
    </x-slot>

<div class="py-8">
    <div class="mx-auto max-w-xl">
        @if(session('success'))
            <div class="mb-6 alert alert-success">
                <x-icon name="check" class="mt-0.5 h-4 w-4 shrink-0" />
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if(session('error'))
            <div class="mb-6 alert alert-error">
                <x-icon name="alert" class="mt-0.5 h-4 w-4 shrink-0" />
                <span>{{ session('error') }}</span>
            </div>
        @endif

        <!-- Printable Claim Slip -->
        <article class="receipt-card" id="slip-content">
            <header class="slip-header">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-walnut-400 dark:text-walnut-300">
                            Keats' Library Collection
                        </p>
                        <h2 class="font-serif text-xl font-semibold text-ink dark:text-parchment-50">Claim Slip</h2>
                    </div>
                    <x-icon name="book" class="h-10 w-10 text-brass-600 dark:text-brass-400 opacity-50" />
                </div>
                <div class="slip-rule" aria-hidden="true"></div>
            </header>

            <dl class="slip-body grid grid-cols-2 gap-x-6 gap-y-3 text-sm">
                <div>
                    <dt class="text-walnut-400 dark:text-walnut-300">Reservation No.</dt>
                    <dd class="cell-strong font-mono">{{ $reservation->res_no }}</dd>
                </div>
                <div>
                    <dt class="text-walnut-400 dark:text-walnut-300">Status</dt>
                    <dd>
                        <span class="badge badge-warning">{{ $reservation->status_label }}</span>
                    </dd>
                </div>

                <div>
                    <dt class="text-walnut-400 dark:text-walnut-300">Student</dt>
                    <dd class="cell-strong">{{ $reservation->student->firstname }} {{ $reservation->student->lastname }}</dd>
                </div>
                <div>
                    <dt class="text-walnut-400 dark:text-walnut-300">Student ID</dt>
                    <dd>{{ $reservation->student->student_id }}</dd>
                </div>

                <div>
                    <dt class="text-walnut-400 dark:text-walnut-300">Book</dt>
                    <dd class="cell-strong">{{ $reservation->book->name }}</dd>
                </div>
                <div>
                    <dt class="text-walnut-400 dark:text-walnut-300">Author</dt>
                    <dd>{{ $reservation->book->author }}</dd>
                </div>

                <div>
                    <dt class="text-walnut-400 dark:text-walnut-300">ISBN</dt>
                    <dd class="font-mono">{{ $reservation->book->isbn ?: 'No ISBN' }}</dd>
                </div>
                <div>
                    <dt class="text-walnut-400 dark:text-walnut-300">Category</dt>
                    <dd>{{ $reservation->book->category->name ?? 'Uncategorized' }}</dd>
                </div>

                <div>
                    <dt class="text-walnut-400 dark:text-walnut-300">Requested Loan</dt>
                    <dd>{{ $reservation->loan_length_label }}</dd>
                </div>
                <div>
                    <dt class="text-walnut-400 dark:text-walnut-300">Pick Up By</dt>
                    <dd>{{ $reservation->pickup_label }}</dd>
                </div>

                <div class="sm:col-span-2">
                    <dt class="text-walnut-400 dark:text-walnut-300">Expires</dt>
                    <dd class="cell-strong text-burgundy-700 dark:text-burgundy-300">{{ $reservation->expires_at?->format('M d, Y H:i') }}</dd>
                </div>

                <div class="sm:col-span-2">
                    <dt class="text-walnut-400 dark:text-walnut-300">Instructions</dt>
                    <dd class="text-walnut-600 dark:text-walnut-200 space-y-1">
                        <p>• Present this slip at the library desk to collect the book.</p>
                        <p>• A librarian will scan the QR code below to verify and check out the book.</p>
                        <p>• The loan period starts when the librarian confirms the checkout.</p>
                        <p>• This slip expires on <strong>{{ $reservation->expires_at?->format('M d, Y') }}</strong> — unclaimed copies will be released.</p>
                    </dd>
                </div>
            </dl>

            <!-- QR Code Section -->
            <div class="slip-qr mt-6 pt-4 border-t border-parchment-300 dark:border-walnut-700 text-center">
                <p class="text-xs text-walnut-400 dark:text-walnut-300 mb-2">Scan to verify at the desk</p>
                <div class="inline-block p-2 bg-white dark:bg-parchment-100 rounded">
                    {!! \App\Services\QrCodeService::svg($reservation->verificationUrl()) !!}
                </div>
                <p class="mt-2 text-xs font-mono text-walnut-500 dark:text-walnut-300 break-all">{{ $reservation->verificationUrl() }}</p>
            </div>

            <footer class="slip-footer mt-6 pt-4 border-t border-parchment-300 dark:border-walnut-700">
                <div class="flex flex-col sm:flex-row items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <x-icon name="info" class="h-5 w-5 text-walnut-400 shrink-0" />
                        <span class="text-xs text-walnut-500 dark:text-walnut-300">
                            Keep this slip until the book is checked out.
                        </span>
                    </div>
                    <div class="text-xs text-walnut-400 dark:text-walnut-300 font-mono">
                        RSV: {{ $reservation->res_no }}
                    </div>
                </div>
            </footer>
        </article>

        <!-- Action Buttons (hidden on print) -->
        <div class="mt-6 flex flex-wrap items-center justify-end gap-3 no-print">
            <button type="button" onclick="window.print()" class="btn btn-primary">
                <x-icon name="printer" class="h-4 w-4" />
                Print Claim Slip
            </button>
            @if($reservation->isPending())
                <form action="{{ route('student.reservation.cancel', $reservation->id) }}" method="POST"
                    data-confirm="Cancel this request? The copy will be released for others." data-confirm-ok="Cancel request"
                    class="inline">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">
                        <x-icon name="x" class="h-4 w-4" />
                        Cancel Request
                    </button>
                </form>
            @endif
            <a href="{{ route('student.dashboard') }}" class="btn btn-secondary">Back to Dashboard</a>
        </div>
    </div>
</div>

<style>
.receipt-card {
    background: #fdfcf7;
    border: 1px solid #e8e0d0;
    border-radius: 12px;
    padding: 1.5rem;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}
.dark .receipt-card {
    background: #1a1712;
    border-color: #3d3428;
    box-shadow: 0 2px 8px rgba(0,0,0,0.3);
}
.slip-rule {
    border-top: 2px double #c9b896;
    margin-bottom: 1rem;
}
.dark .slip-rule {
    border-color: #5a4a32;
}
@media print {
    .no-print { display: none !important; }
    body { background: #fff !important; }
    .receipt-card { box-shadow: none !important; border: 1px solid #000 !important; }
}
</style>
</x-app-layout>