@extends('admin.layouts.master')

@section('title')
Verify Reservation | {{ $reservation->res_no }}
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
                <span aria-current="page">Verify {{ $reservation->res_no }}</span>
            </nav>
            <h1 class="page-title">Verify &amp; Checkout</h1>
            <p class="page-sub">Review the claim slip details and set the due date to complete the loan.</p>
        </div>
    </div>

    @if(session('error'))
        <div class="mx-auto max-w-2xl mb-6 alert alert-error" role="alert">
            <x-icon name="alert" class="mt-0.5 h-4 w-4 shrink-0" />
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="mx-auto max-w-2xl mb-6 alert alert-error" role="alert">
            <x-icon name="alert" class="mt-0.5 h-4 w-4 shrink-0" />
            <div>
                @foreach($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        </div>
    @endif

    @if(session('success'))
        <div class="mx-auto max-w-2xl mb-6 alert alert-success" role="status">
            <x-icon name="check" class="mt-0.5 h-4 w-4 shrink-0" />
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <div class="mx-auto max-w-2xl">
        <!-- Reservation Details Card -->
        <div class="card mb-6">
            <div class="card-header">
                <h2 class="card-title">Claim Slip Details</h2>
                <p class="card-subtitle">Reservation <span class="cell-strong">{{ $reservation->res_no }}</span></p>
            </div>
            <div class="card-body space-y-4">
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3 text-sm">
                    <div>
                        <dt class="text-walnut-500 dark:text-walnut-300">Student</dt>
                        <dd class="cell-strong">{{ $reservation->student->firstname }} {{ $reservation->student->lastname }} ({{ $reservation->student->student_id }})</dd>
                    </div>
                    <div>
                        <dt class="text-walnut-500 dark:text-walnut-300">Verification Status</dt>
                        <dd>
                            @if($reservation->student->isVerified())
                                <span class="badge badge-success">Verified</span>
                            @else
                                <span class="badge badge-warning">{{ ucfirst($reservation->student->verification_status) }}</span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-walnut-500 dark:text-walnut-300">Book</dt>
                        <dd class="cell-strong">{{ $reservation->book->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-walnut-500 dark:text-walnut-300">Author / ISBN</dt>
                        <dd>{{ $reservation->book->author }} / {{ $reservation->book->isbn ?: 'No ISBN' }}</dd>
                    </div>
                    <div>
                        <dt class="text-walnut-500 dark:text-walnut-300">Requested Loan</dt>
                        <dd>{{ $reservation->loan_length_label }}</dd>
                    </div>
                    <div>
                        <dt class="text-walnut-500 dark:text-walnut-300">Pickup By</dt>
                        <dd>{{ $reservation->pickup_label }}</dd>
                    </div>
                    <div>
                        <dt class="text-walnut-500 dark:text-walnut-300">Expires</dt>
                        <dd>{{ $reservation->expires_at?->format('M d, Y H:i') }}</dd>
                    </div>
                    <div>
                        <dt class="text-walnut-500 dark:text-walnut-300">Status</dt>
                        <dd>
                            @switch($reservation->status)
                                @case('pending')
                                    <span class="badge badge-warning">Pending</span>
                                    @break
                                @case('completed')
                                    <span class="badge badge-success">Completed</span>
                                    @break
                                @case('cancelled')
                                    <span class="badge badge-neutral">Cancelled</span>
                                    @break
                                @case('expired')
                                    <span class="badge badge-danger">Expired</span>
                                    @break
                                @default
                                    <span class="badge">{{ ucfirst($reservation->status) }}</span>
                            @endswitch
                        </dd>
                    </div>
                </dl>
            </div>
        </div>

        <!-- Action Section -->
        @if($reservation->status === 'pending' && ! $reservation->isExpired())
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Complete Checkout</h2>
                    <p class="card-subtitle">Confirm the loan details and create the transaction.</p>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('reservation.fulfill', ['token' => $reservation->qr_token]) }}">
                        @csrf

                        <div class="mb-4">
                            <label for="due_date" class="label">Due Date <span class="text-burgundy-600 dark:text-burgundy-300" aria-hidden="true">*</span></label>
                            <input type="date" name="due_date" id="due_date"
                                value="{{ old('due_date', $reservation->computedDueDate()->toDateString()) }}"
                                min="{{ now()->toDateString() }}"
                                class="input w-full max-w-xs"
                                @error('due_date') aria-invalid="true" aria-describedby="due-date-error" @enderror
                                required>
                            @error('due_date')
                                <p id="due-date-error" class="error-text">{{ $message }}</p>
                            @enderror
                            <p class="field-hint">
                                Based on requested loan length: {{ $reservation->effectiveLoanDays() }} days from today.
                                Adjust if needed.
                            </p>
                        </div>

                        <div class="mb-4">
                            <label for="notes" class="label">Notes (optional)</label>
                            <textarea name="notes" id="notes" rows="2" class="input w-full max-w-md"
                                placeholder="Any notes for the transaction record...">{{ old('notes') }}</textarea>
                        </div>

                        <div class="flex items-center justify-end gap-3">
                            <a href="{{ route('reservation.index') }}" class="btn btn-secondary">Back</a>
                            <button type="submit" class="btn btn-primary">
                                <x-icon name="check" class="h-4 w-4" />
                                Confirm Checkout
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        @elseif($reservation->status === 'completed')
            <div class="card border-moss-500/30 dark:border-moss-400/30">
                <div class="card-header bg-moss-500/10 dark:bg-moss-500/15">
                    <h2 class="card-title flex items-center gap-2">
                        <x-icon name="check" class="h-5 w-5 text-moss-600 dark:text-moss-400" />
                        Checkout Completed
                    </h2>
                    <p class="card-subtitle">The loan has been recorded.</p>
                </div>
                <div class="card-body">
                    @if($reservation->transaction)
                        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3 text-sm mb-4">
                            <div>
                                <dt class="text-walnut-500 dark:text-walnut-300">Transaction No.</dt>
                                <dd class="cell-strong font-mono">{{ $reservation->transaction->txn_no }}</dd>
                            </div>
                            <div>
                                <dt class="text-walnut-500 dark:text-walnut-300">Checked Out</dt>
                                <dd>{{ $reservation->transaction->date_borrowed?->format('M d, Y H:i') }}</dd>
                            </div>
                            <div>
                                <dt class="text-walnut-500 dark:text-walnut-300">Due Date</dt>
                                <dd class="cell-strong">{{ $reservation->transaction->due_date?->format('M d, Y') }}</dd>
                            </div>
                            <div>
                                <dt class="text-walnut-500 dark:text-walnut-300">Processed By</dt>
                                <dd>{{ $reservation->transaction->by }}</dd>
                            </div>
                        </dl>
                    @endif

                    <div class="flex items-center justify-end gap-3">
                        <a href="{{ route('reservation.receipt', $reservation->id) }}"
                            class="btn btn-primary">
                            <x-icon name="receipt" class="h-4 w-4" />
                            View Checkout Receipt
                        </a>
                        <a href="{{ route('reservation.index') }}" class="btn btn-secondary">Back to List</a>
                    </div>
                </div>
            </div>

        @elseif($reservation->status === 'expired')
            <div class="card border-burgundy-500/30 dark:border-burgundy-400/30">
                <div class="card-header bg-burgundy-500/10 dark:bg-burgundy-500/15">
                    <h2 class="card-title flex items-center gap-2">
                        <x-icon name="clock" class="h-5 w-5 text-burgundy-600 dark:text-burgundy-400" />
                        Reservation Expired
                    </h2>
                    <p class="card-subtitle">The pickup window has passed.</p>
                </div>
                <div class="card-body">
                    <p class="text-walnut-600 dark:text-walnut-300">
                        This reservation expired on {{ $reservation->expires_at?->format('M d, Y H:i') }}.
                        The copy has been released back to the available shelf.
                    </p>
                    <div class="mt-4">
                        <a href="{{ route('reservation.index') }}" class="btn btn-secondary">Back to List</a>
                    </div>
                </div>
            </div>

        @elseif($reservation->status === 'cancelled')
            <div class="card border-walnut-300 dark:border-walnut-700">
                <div class="card-header bg-parchment-50 dark:bg-walnut-900">
                    <h2 class="card-title flex items-center gap-2">
                        <x-icon name="close" class="h-5 w-5 text-walnut-600 dark:text-walnut-400" />
                        Reservation Cancelled
                    </h2>
                    <p class="card-subtitle">This request was cancelled.</p>
                </div>
                <div class="card-body">
                    <p class="text-walnut-600 dark:text-walnut-300">
                        The copy has been released back to the available shelf.
                    </p>
                    <div class="mt-4">
                        <a href="{{ route('reservation.index') }}" class="btn btn-secondary">Back to List</a>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection