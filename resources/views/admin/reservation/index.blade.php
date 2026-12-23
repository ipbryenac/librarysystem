@extends('admin.layouts.master')

@section('title')
Reservations | Index
@endsection

@section('contents')
<div class="page-wrap">
    <div class="page-head">
        <div>
            <nav class="page-crumb" aria-label="Breadcrumb">
                <a href="{{ route('dashboard') }}">Dashboard</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">Reservations</span>
            </nav>
            <h1 class="page-title">Reservation Requests</h1>
            <p class="page-sub">Verify claim slips at the desk or review past reservations.</p>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">List of Reservations</h2>
                <p class="card-subtitle">{{ $reservations->total() }} {{ Str::plural('record', $reservations->total()) }}</p>
            </div>

            <form method="GET" action="{{ route('reservation.index') }}" class="flex flex-wrap items-center gap-2">
                <div class="relative">
                    <label for="reservation-search" class="sr-only">Search reservations</label>
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-walnut-500 dark:text-walnut-400">
                        <x-icon name="search" class="h-4 w-4" />
                    </span>
                    <input type="search" id="reservation-search" name="search" class="input w-56 pl-9 sm:w-64" placeholder="Search RSV, student, or book…" value="{{ $search ?? '' }}">
                </div>
                <select name="status" class="select w-auto" aria-label="Filter by status">
                    <option value="all" {{ ($status ?? 'all') === 'all' ? 'selected' : '' }}>All Statuses</option>
                    <option value="pending" {{ ($status ?? '') === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="completed" {{ ($status ?? '') === 'completed' ? 'selected' : '' }}>Completed</option>
                    <option value="cancelled" {{ ($status ?? '') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                    <option value="expired" {{ ($status ?? '') === 'expired' ? 'selected' : '' }}>Expired</option>
                </select>
                <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
                @if(!empty($search) || (($status ?? 'all') !== 'all'))
                    <a href="{{ route('reservation.index') }}" class="btn btn-ghost btn-sm">Reset</a>
                @endif
            </form>
        </div>

        <div class="card-body">
            <p id="reservation-table-hint" class="mb-2 text-xs text-walnut-500 dark:text-walnut-300 xl:hidden">
                Swipe or scroll the table sideways to see status and actions.
            </p>
            <div class="table-wrap" tabindex="0" role="region" aria-label="Reservations" aria-describedby="reservation-table-hint">
                <table class="data-table table-reservations">
                    <thead>
                        <tr>
                            <th scope="col" class="hidden 2xl:table-cell">ID</th>
                            <th scope="col">Reservation No.</th>
                            <th scope="col">Student</th>
                            <th scope="col">Book</th>
                            <th scope="col">Loan</th>
                            <th scope="col" class="hidden 2xl:table-cell">Pickup By</th>
                            <th scope="col">Expires</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($reservations as $reservation)
                            <tr>
                                <td class="hidden 2xl:table-cell text-walnut-500 dark:text-walnut-300">{{ $reservation->id }}</td>
                                <td class="cell-strong whitespace-nowrap">{{ $reservation->res_no }}</td>
                                <td>
                                    @if($reservation->student)
                                        <span class="block">{{ $reservation->student->firstname }} {{ $reservation->student->lastname }}</span>
                                        <span class="block text-xs text-walnut-500 dark:text-walnut-300">{{ $reservation->student->student_id }}</span>
                                    @else
                                        <span class="text-walnut-500 dark:text-walnut-300">N/A</span>
                                    @endif
                                </td>
                                <td>{{ $reservation->book->name ?? 'Archived Book' }}</td>
                                <td class="whitespace-nowrap">{{ $reservation->loan_length_label }}</td>
                                <td class="hidden whitespace-nowrap text-xs 2xl:table-cell">{{ $reservation->pickup_label }}</td>
                                <td class="whitespace-nowrap text-xs">
                                    {{ $reservation->expires_at?->format('M d, Y H:i') }}
                                    <span class="mt-0.5 block text-[11px] text-walnut-500 dark:text-walnut-300 2xl:hidden">Pickup {{ $reservation->pickup_label }}</span>
                                </td>
                                <td>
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
                                </td>
                                <td>
                                    <div class="flex items-center justify-end gap-1.5">
                                        @if($reservation->status === 'pending')
                                            <a href="{{ route('reservation.verify', ['token' => $reservation->qr_token]) }}"
                                                class="btn btn-primary btn-sm" title="Verify & Checkout"
                                                aria-label="Checkout reservation {{ $reservation->res_no }}">
                                                <x-icon name="check" class="h-3.5 w-3.5" />
                                                Checkout
                                            </a>
                                            <form action="{{ route('reservation.cancel', $reservation->id) }}" method="POST"
                                                data-confirm="Cancel this reservation and release the copy?" data-confirm-ok="Cancel reservation">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm"
                                                    title="Cancel Reservation"
                                                    aria-label="Cancel reservation {{ $reservation->res_no }}">
                                                    <x-icon name="close" class="h-3.5 w-3.5" />
                                                </button>
                                            </form>
                                        @elseif($reservation->status === 'completed')
                                            <a href="{{ route('reservation.receipt', $reservation->id) }}"
                                                class="btn btn-secondary btn-sm" title="View Checkout Receipt"
                                                aria-label="Receipt for {{ $reservation->res_no }}">
                                                <x-icon name="receipt" class="h-3.5 w-3.5" />
                                                Receipt
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="py-10 text-center text-walnut-500 dark:text-walnut-300">
                                    <x-icon name="swap" class="mx-auto mb-2 h-8 w-8 opacity-40" />
                                    <p>No reservations found.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $reservations->links() }}
        </div>
    </div>
</div>
@endsection