@extends('admin.layouts.master')
@section('title')
Library | Dashboard
@endsection

@section('contents')
@php
    $donutPalette = ['#a56f22', '#7f5c3e', '#4b6642', '#9a4038', '#8c6b4a', '#c08a2e', '#6b7a4b', '#7a4a3a'];
    $categoryTotal = max(1, (int) $categoryBreakdown->sum('books_count'));
    $circumference = 2 * M_PI * 42;
    $arcOffset = 0;

    $barMax = max(1, (int) $monthlyBorrowed->max(), (int) $monthlyReturned->max());

    $stats = [
        ['label' => 'Total Books', 'value' => $totalBooks, 'hint' => number_format($availableBooks) . ' copies available'],
        ['label' => 'Students', 'value' => $totalStudents, 'hint' => 'Registered borrowers'],
        ['label' => 'Active Loans', 'value' => $activeLoans, 'hint' => 'Currently checked out'],
        ['label' => 'Overdue', 'value' => $overdueLoans, 'hint' => 'Past due date'],
        ['label' => 'Returned', 'value' => $returnedLoans, 'hint' => 'Completed loans'],
        ['label' => 'Categories', 'value' => $totalCategories, 'hint' => 'Catalog sections'],
    ];
@endphp

<div class="page-wrap">

    {{-- Page head ---------------------------------------------------- --}}
    <div class="page-head">
        <div>
            <div class="page-crumb">
                <a href="{{ route('dashboard') }}">Dashboard</a>
                <span aria-hidden="true">/</span>
                <span>Library</span>
            </div>
            <h1 class="page-title">Library Management</h1>
            <p class="page-sub">The reading room at a glance: collection, borrowers and circulation.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('book.create') }}" class="btn btn-secondary">
                <x-icon name="book" class="h-4 w-4" />
                Add Book
            </a>
            <a href="{{ route('transaction.create') }}" class="btn btn-primary">
                <x-icon name="plus" class="h-4 w-4" />
                New Loan
            </a>
        </div>
    </div>

    @if($pendingVerifications > 0)
        <a href="{{ route('student.index') }}" class="alert alert-warning transition hover:brightness-[0.99]">
            <x-icon name="shield-check" class="mt-0.5 h-4 w-4 shrink-0" />
            <span>
                <strong>{{ $pendingVerifications }}</strong>
                {{ Str::plural('registration', $pendingVerifications) }} waiting for student ID review.
            </span>
            <span class="ml-auto hidden text-[11px] font-semibold uppercase tracking-wider sm:inline">Review &rarr;</span>
        </a>
    @endif

    @if($pendingReservations > 0)
        <a href="{{ route('reservation.index') }}" class="alert alert-warning transition hover:brightness-[0.99]">
            <x-icon name="clock" class="mt-0.5 h-4 w-4 shrink-0" />
            <span>
                <strong>{{ $pendingReservations }}</strong>
                {{ Str::plural('reservation request', $pendingReservations) }} awaiting pickup at the desk.
            </span>
            <span class="ml-auto hidden text-[11px] font-semibold uppercase tracking-wider sm:inline">Verify &rarr;</span>
        </a>
    @endif

    {{-- Stats + category donut -------------------------------------- --}}
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:col-span-2 xl:grid-cols-3">
            @foreach ($stats as $stat)
                <div class="card">
                    <div class="card-body">
                        <p class="text-sm font-medium text-walnut-500 dark:text-walnut-300">
                            {{ $stat['label'] }}
                        </p>
                        <p class="mt-1 font-serif text-2xl font-semibold text-ink sm:text-3xl dark:text-parchment-50">
                            {{ number_format($stat['value']) }}
                        </p>
                        <p class="mt-1 text-xs text-walnut-500 dark:text-walnut-300">{{ $stat['hint'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Books by Category</h2>
                    <p class="card-subtitle">How the shelves are arranged</p>
                </div>
                <a href="{{ route('category.index') }}" class="btn btn-ghost btn-sm">Manage</a>
            </div>
            <div class="card-body">
                @if ($categoryBreakdown->isEmpty())
                    <p class="py-10 text-center text-sm text-walnut-400 dark:text-walnut-300">No categories yet.</p>
                @else
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:gap-5">
                        <svg viewBox="0 0 120 120" class="mx-auto h-36 w-36 shrink-0 sm:mx-0" role="img" aria-label="Books by category">
                            <g transform="rotate(-90 60 60)">
                                <circle cx="60" cy="60" r="42" fill="none" stroke-width="14"
                                    class="stroke-parchment-200 dark:stroke-walnut-800" />
                                @foreach ($categoryBreakdown as $i => $category)
                                    @php
                                        $arc = ((int) $category->books_count / $categoryTotal) * $circumference;
                                    @endphp
                                    <circle cx="60" cy="60" r="42" fill="none" stroke-width="14"
                                        stroke="{{ $donutPalette[$i % count($donutPalette)] }}"
                                        stroke-dasharray="{{ max(0, $arc - 1.5) }} {{ $circumference }}"
                                        stroke-dashoffset="{{ -$arcOffset }}" />
                                    @php $arcOffset += $arc; @endphp
                                @endforeach
                            </g>
                            <text x="60" y="57" text-anchor="middle"
                                class="fill-walnut-500 font-sans text-[9px] uppercase tracking-widest dark:fill-walnut-300">Volumes</text>
                            <text x="60" y="71" text-anchor="middle"
                                class="fill-ink font-serif text-[17px] font-semibold dark:fill-parchment-50">{{ number_format($categoryBreakdown->sum('books_count')) }}</text>
                        </svg>

                        <ul class="min-w-0 flex-1 space-y-2">
                            @foreach ($categoryBreakdown as $i => $category)
                                <li class="flex items-start gap-2 text-sm">
                                    <span class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full"
                                        style="background-color: {{ $donutPalette[$i % count($donutPalette)] }}"></span>
                                    <span class="break-words text-walnut-700 dark:text-parchment-200">{{ $category->name }}</span>
                                    <span class="ml-auto shrink-0 pl-2 font-medium text-walnut-500 dark:text-walnut-300">{{ $category->books_count }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- New arrivals / circulation / overdue ------------------------ --}}
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">New Arrivals</h2>
                <a href="{{ route('book.index') }}" class="btn btn-ghost btn-sm">View All</a>
            </div>
            <div class="card-body">
                <ul class="divide-y divide-parchment-200/80 dark:divide-walnut-800">
                    @forelse ($newArrivals as $book)
                        <li class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                            <div class="min-w-0">
                                <p class="break-words text-sm font-medium text-ink dark:text-parchment-100">{{ $book->name }}</p>
                                <p class="break-words text-xs text-walnut-500 dark:text-walnut-300">
                                    by {{ $book->author }} &middot; {{ $book->category->name ?? 'Uncategorized' }}
                                </p>
                            </div>
                            @if ($book->isBorrowed())
                                <span class="badge badge-warning shrink-0">Borrowed</span>
                            @elseif ($book->is_active)
                                <span class="badge badge-success shrink-0">Available</span>
                            @else
                                <span class="badge badge-neutral shrink-0">Inactive</span>
                            @endif
                        </li>
                    @empty
                        <li class="py-6 text-center text-sm text-walnut-400 dark:text-walnut-300">No books added yet.</li>
                    @endforelse
                </ul>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Monthly Circulation</h2>
                    <p class="card-subtitle">Borrowed vs returned &middot; last 6 months</p>
                </div>
            </div>
            <div class="card-body">
                @if ($monthlyLabels->isEmpty())
                    <p class="py-10 text-center text-sm text-walnut-500 dark:text-walnut-300">No circulation data yet.</p>
                @else
                    <table class="w-full border-collapse text-sm">
                        <caption class="sr-only">Borrowed and returned books over the last 6 months</caption>
                        <thead>
                            <tr class="text-left text-xs font-semibold text-walnut-500 dark:text-walnut-300">
                                <th scope="col" class="pb-2 pr-2">Month</th>
                                <th scope="col" class="pb-2 pr-2">Borrowed</th>
                                <th scope="col" class="pb-2">Returned</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-parchment-200/70 dark:divide-walnut-800">
                            @foreach ($monthlyLabels as $i => $label)
                                @php
                                    $borrowed = (int) ($monthlyBorrowed[$i] ?? 0);
                                    $returned = (int) ($monthlyReturned[$i] ?? 0);
                                @endphp
                                <tr>
                                    <th scope="row" class="py-2 pr-2 text-left text-xs font-medium text-walnut-600 dark:text-parchment-200">{{ $label }}</th>
                                    <td class="py-2 pr-2">
                                        <div class="flex items-center gap-2">
                                            <div class="h-1.5 min-w-0 flex-1 overflow-hidden rounded-full bg-parchment-200/70 dark:bg-walnut-800">
                                                <div class="h-full rounded-full bg-brass-500 dark:bg-brass-400" style="width: {{ round($borrowed / $barMax * 100) }}%"></div>
                                            </div>
                                            <span class="w-6 shrink-0 text-right text-xs font-medium tabular-nums text-walnut-700 dark:text-parchment-200">{{ $borrowed }}</span>
                                        </div>
                                    </td>
                                    <td class="py-2">
                                        <div class="flex items-center gap-2">
                                            <div class="h-1.5 min-w-0 flex-1 overflow-hidden rounded-full bg-parchment-200/70 dark:bg-walnut-800">
                                                <div class="h-full rounded-full bg-clay-500 dark:bg-clay-400" style="width: {{ round($returned / $barMax * 100) }}%"></div>
                                            </div>
                                            <span class="w-6 shrink-0 text-right text-xs font-medium tabular-nums text-walnut-700 dark:text-parchment-200">{{ $returned }}</span>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Overdue Alerts</h2>
                <a href="{{ route('transaction.index', ['status' => 'overdue']) }}" class="btn btn-ghost btn-sm">View All</a>
            </div>
            <div class="card-body">
                <ul class="divide-y divide-parchment-200/80 dark:divide-walnut-800">
                    @forelse ($overdueTransactions as $overdue)
                        <li class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                            <div class="min-w-0">
                                <p class="break-words text-sm font-medium text-ink dark:text-parchment-100">
                                    {{ $overdue->student ? $overdue->student->firstname . ' ' . $overdue->student->lastname : 'Unknown Student' }}
                                </p>
                                <p class="break-words text-xs text-walnut-500 dark:text-walnut-300">
                                    &ldquo;{{ $overdue->book->name ?? 'Deleted Book' }}&rdquo; &middot; Due {{ $overdue->due_date?->format('M d, Y') }}
                                </p>
                            </div>
                            <form action="{{ route('transaction.return', $overdue->id) }}" method="POST" class="shrink-0"
                                data-confirm="Mark this book as returned?" data-confirm-ok="Mark returned">
                                @csrf
                                <button type="submit" class="btn btn-soft-success btn-sm" title="Mark as Returned">
                                    <x-icon name="check" class="h-3.5 w-3.5" />
                                    Return
                                </button>
                            </form>
                        </li>
                    @empty
                        <li class="py-6 text-center text-sm text-walnut-400 dark:text-walnut-300">No overdue loans right now.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>

    {{-- Recent loans -------------------------------------------------- --}}
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Recent Loans</h2>
            <a href="{{ route('transaction.index') }}" class="btn btn-soft-primary btn-sm">Manage All Transactions</a>
        </div>
        <div class="card-body">
            <p class="mb-2 text-xs text-walnut-500 sm:hidden dark:text-walnut-300">Swipe the table sideways to see all columns.</p>
            <div class="table-wrap" tabindex="0" role="region" aria-label="Recent loans table">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>TXN #</th>
                            <th>Date Borrowed</th>
                            <th>Book</th>
                            <th>Borrower</th>
                            <th>Due Date</th>
                            <th>Status</th>
                            <th class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentTransactions as $txn)
                            <tr>
                                <td class="cell-strong whitespace-nowrap font-mono text-xs">{{ $txn->txn_no }}</td>
                                <td class="whitespace-nowrap">{{ $txn->date_borrowed?->format('Y-m-d') ?? $txn->date_borrowed }}</td>
                                <td>{{ $txn->book->name ?? 'Archived Book' }}</td>
                                <td>{{ $txn->student ? $txn->student->firstname . ' ' . $txn->student->lastname : 'N/A' }}</td>
                                <td class="whitespace-nowrap">{{ $txn->due_date?->format('Y-m-d') ?? $txn->due_date }}</td>
                                <td class="whitespace-nowrap">
                                    @if ($txn->status === 'Returned')
                                        <span class="badge badge-success">Returned</span>
                                    @elseif ($txn->status === 'Overdue')
                                        <span class="badge badge-danger">Overdue</span>
                                    @else
                                        <span class="badge badge-warning">Borrowed</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap text-right">
                                    @if (!$txn->isReturned())
                                        <form action="{{ route('transaction.return', $txn->id) }}" method="POST" class="inline"
                                            data-confirm="Mark this book as returned?" data-confirm-ok="Mark returned">
                                            @csrf
                                            <button type="submit" class="btn btn-soft-success btn-sm whitespace-nowrap">Mark Returned</button>
                                        </form>
                                    @else
                                        <span class="text-xs text-walnut-400 dark:text-walnut-300">
                                            Returned {{ $txn->return_date?->format('M d, Y') }}
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center text-walnut-400 dark:text-walnut-300">
                                    No loan transactions recorded yet.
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
