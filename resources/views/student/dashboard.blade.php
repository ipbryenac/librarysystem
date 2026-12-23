<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="mb-1 text-[11px] font-semibold uppercase tracking-[0.18em] text-walnut-400 dark:text-walnut-300">
                    Student Portal
                </p>
                <h1 class="font-serif text-2xl font-semibold leading-tight text-ink dark:text-parchment-50">
                    {{ __("Keats' Library Collection") }}
                </h1>
                <p class="mt-1 text-sm text-walnut-500 dark:text-walnut-200">
                    Signed in as {{ $user->name }}
                    @if($student)
                        &middot; ID: {{ $student->student_id }}
                        @if($student->course)
                            &middot; {{ $student->course }}
                        @endif
                        @if($student->year_level)
                            (Year {{ $student->year_level }})
                        @endif
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto">
                <div class="inline-flex items-center gap-1 rounded-full border border-parchment-300 bg-paper p-1 text-xs dark:border-walnut-700 dark:bg-walnut-900"
                    role="group" aria-label="Choose how to browse the shelves">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-brass-700 px-3 py-1.5 font-semibold text-parchment-50">
                        <x-icon name="book" class="h-3.5 w-3.5" />
                        Card view
                    </span>
                    <a href="{{ route('catalog3d', array_filter(['q' => $search])) }}"
                        class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 font-semibold text-walnut-600 transition hover:bg-parchment-100 dark:text-parchment-200 dark:hover:bg-walnut-800">
                        <x-icon name="cube" class="h-3.5 w-3.5" />
                        3D shelves
                    </a>
                </div>
                <a href="{{ route('settings.edit') }}" class="btn btn-ghost btn-icon" aria-label="Appearance settings">
                    <x-icon name="settings" class="h-[18px] w-[18px]" />
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            @if(session('success'))
                <div class="alert alert-success">
                    <x-icon name="check" class="mt-0.5 h-4 w-4 shrink-0" />
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-error">
                    <x-icon name="alert" class="mt-0.5 h-4 w-4 shrink-0" />
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if($student && $student->isPendingVerification())
                <div class="alert alert-warning">
                    <x-icon name="shield-check" class="mt-0.5 h-4 w-4 shrink-0" />
                    <span>
                        Your student ID document is waiting for librarian review. You can browse the catalog now;
                        borrowing unlocks once the registration is approved.
                    </span>
                </div>
            @elseif($student && $student->isRejected())
                <div class="alert alert-error">
                    <x-icon name="alert" class="mt-0.5 h-4 w-4 shrink-0" />
                    <span>
                        Your registration document was not accepted. Please contact the librarian to submit a clearer copy.
                    </span>
                </div>
            @endif

            <!-- Summary Cards -->
            <div class="grid grid-cols-2 gap-3 sm:gap-4 sm:grid-cols-4">
                <div class="card">
                    <div class="card-body">
                        <p class="text-sm font-medium text-walnut-500 dark:text-walnut-300">Currently Borrowed</p>
                        <p class="mt-1 font-serif text-2xl font-semibold text-brass-700 sm:text-3xl dark:text-brass-300">{{ $activeLoansCount }}</p>
                        <p class="mt-1 text-xs text-walnut-500 dark:text-walnut-300">Active books checked out</p>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <p class="text-sm font-medium text-walnut-500 dark:text-walnut-300">Overdue Books</p>
                        <p class="mt-1 font-serif text-2xl font-semibold sm:text-3xl {{ $overdueCount > 0 ? 'text-burgundy-600 dark:text-burgundy-300' : 'text-ink dark:text-parchment-50' }}">
                            {{ $overdueCount }}
                        </p>
                        <p class="mt-1 text-xs text-walnut-500 dark:text-walnut-300">Past due date</p>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <p class="text-sm font-medium text-walnut-500 dark:text-walnut-300">Books Returned</p>
                        <p class="mt-1 font-serif text-2xl font-semibold text-moss-600 sm:text-3xl dark:text-moss-300">{{ $returnedCount }}</p>
                        <p class="mt-1 text-xs text-walnut-500 dark:text-walnut-300">Completed borrow history</p>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <p class="text-sm font-medium text-walnut-500 dark:text-walnut-300">Pending Requests</p>
                        <p class="mt-1 font-serif text-2xl font-semibold text-brass-700 sm:text-3xl dark:text-brass-300">{{ $pendingReservations->count() }}</p>
                        <p class="mt-1 text-xs text-walnut-500 dark:text-walnut-300">Awaiting librarian checkout</p>
                    </div>
                </div>
            </div>

            <!-- My Requests (Pending Reservations) -->
            @if($student && $pendingReservations->isNotEmpty())
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">My Pending Requests</h3>
                        <p class="card-subtitle">These books are reserved for you. Present the claim slip at the desk to check them out.</p>
                    </div>
                    <div class="card-body">
                        <p class="mb-2 text-xs text-walnut-500 sm:hidden dark:text-walnut-300">Swipe the table sideways to see all columns.</p>
                        <div class="table-wrap" tabindex="0" role="region" aria-label="Pending requests table">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Reservation #</th>
                                        <th>Book</th>
                                        <th>Author</th>
                                        <th>Loan Length</th>
                                        <th>Pick Up By</th>
                                        <th>Expires</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($pendingReservations as $res)
                                        <tr>
                                            <td class="whitespace-nowrap font-mono text-xs">{{ $res->res_no }}</td>
                                            <td class="cell-strong">{{ $res->book->name ?? 'Archived Book' }}</td>
                                            <td>{{ $res->book->author ?? '—' }}</td>
                                            <td class="whitespace-nowrap">{{ $res->loan_length_label }}</td>
                                            <td class="whitespace-nowrap text-xs">{{ $res->pickup_label }}</td>
                                            <td class="whitespace-nowrap text-xs text-burgundy-600 dark:text-burgundy-300">{{ $res->expires_at?->format('M d, Y H:i') }}</td>
                                            <td>
                                                <div class="flex items-center justify-end gap-1.5">
                                                    <a href="{{ route('student.reservation.slip', $res->id) }}"
                                                        class="btn btn-primary btn-sm" title="View Claim Slip">
                                                        <x-icon name="receipt" class="h-3.5 w-3.5" />
                                                        Slip
                                                    </a>
                                                    <form action="{{ route('student.reservation.cancel', $res->id) }}" method="POST"
                                                        data-confirm="Cancel this request? The copy will be released for others." data-confirm-ok="Cancel request">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-danger btn-sm" title="Cancel Request">
                                                            <x-icon name="x" class="h-3.5 w-3.5" />
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Library Catalog -->
            <div class="card">
                <div class="card-header">
                    <div>
                        <h3 class="card-title">Library Catalog</h3>
                        <p class="card-subtitle">Browse available titles in the collection.</p>
                    </div>

                    <form method="GET" action="{{ route('student.dashboard') }}" class="flex flex-wrap items-center gap-2">
                        <label for="catalog-search" class="sr-only">Search the catalog</label>
                        <input id="catalog-search" type="text" name="search" value="{{ $search }}" placeholder="Search title, author, ISBN…" class="input w-56">
                        <x-category-filter :categories="$categories" :selected="$categoryIds" />
                        <button type="submit" class="btn btn-primary btn-sm">Search</button>
                        @if($search !== '' || !empty($categoryIds))
                            <a href="{{ route('student.dashboard') }}" class="btn btn-ghost btn-sm">Reset</a>
                        @endif
                    </form>
                </div>

                <div class="card-body">
                    @if($books->isEmpty())
                        <p class="py-6 text-center text-sm text-walnut-400 dark:text-walnut-300">No books match your search.</p>
                    @else
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                            @foreach($books as $book)
                                @php
                                    $availableForReservation = $book->availableForReservation();
                                    $hasPendingHold = $student && $book->hasPendingReservationBy($student->id);
                                    $pendingHold = $hasPendingHold ? $book->pendingReservations()->where('student_id', $student->id)->first() : null;
                                @endphp
                                <div class="flex flex-col justify-between rounded-lg border border-parchment-200 bg-parchment-50/60 p-4 transition hover:border-parchment-300 dark:border-walnut-800 dark:bg-walnut-950/40">
                                    <div>
                                        <div class="flex items-start justify-between gap-2">
                                            <h4 class="font-serif font-semibold text-ink dark:text-parchment-50">{{ $book->name }}</h4>
                                            @if($book->isBorrowed())
                                                <span class="badge badge-warning shrink-0">
                                                    {{ $book->copies > 1 ? 'All '.$book->copies.' on loan' : 'On loan' }}
                                                </span>
                                            @elseif($hasPendingHold)
                                                <span class="badge badge-primary shrink-0">Your request pending</span>
                                            @elseif($availableForReservation > 0)
                                                <span class="badge badge-success shrink-0">{{ $availableForReservation }} of {{ $book->copies }} available</span>
                                            @else
                                                <span class="badge badge-warning shrink-0">Reserved by others</span>
                                            @endif
                                        </div>
                                        <p class="mt-1 flex flex-wrap items-center gap-2 text-sm text-walnut-500 dark:text-walnut-200">
                                            <span>by {{ $book->author }}</span>
                                            @if($book->hasEbook())
                                                <x-ebook-badge label="Online reader" />
                                            @endif
                                        </p>
                                    </div>
                                    <div class="mt-4 flex items-center justify-between border-t border-parchment-200/80 pt-3 text-xs text-walnut-400 dark:border-walnut-800 dark:text-walnut-300">
                                        <span>{{ $book->category->name ?? 'Uncategorized' }}</span>
                                        <span class="font-mono">{{ $book->isbn ?: 'No ISBN' }}</span>
                                    </div>
                                    <div class="mt-3">
                                        @if($book->isBorrowed())
                                            <button type="button" disabled class="btn btn-secondary btn-sm w-full cursor-not-allowed opacity-60">
                                                On Loan
                                            </button>
                                        @elseif($hasPendingHold)
                                            <a href="{{ route('student.reservation.slip', $pendingHold->id) }}"
                                                class="btn btn-primary btn-sm w-full">
                                                <x-icon name="receipt" class="h-4 w-4" />
                                                View Claim Slip
                                            </a>
                                        @elseif($student && $student->isVerified() && $availableForReservation > 0)
                                            <button type="button"
                                                data-borrow-trigger
                                                data-book-id="{{ $book->id }}"
                                                data-book-title="{{ $book->name }}"
                                                class="btn btn-primary btn-sm w-full">
                                                <x-icon name="book" class="h-4 w-4" />
                                                Request to Borrow
                                            </button>
                                        @elseif($student && $student->isVerified())
                                            <button type="button" disabled class="btn btn-secondary btn-sm w-full cursor-not-allowed opacity-60"
                                                title="All copies are currently on loan or reserved">
                                                Unavailable
                                            </button>
                                        @else
                                            <button type="button" disabled class="btn btn-secondary btn-sm w-full cursor-not-allowed opacity-60"
                                                title="{{ ! $student ? 'Your account is not linked to a student profile yet' : 'Borrowing unlocks after librarian verification' }}">
                                                Request to Borrow
                                            </button>
                                        @endif
                                    </div>
                                    @if($book->hasEbook())
                                        <a href="{{ route('reader.show', $book) }}"
                                            class="btn btn-secondary btn-sm mt-2 w-full">
                                            <x-icon name="book" class="h-4 w-4" />
                                            Read online
                                        </a>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <!-- Borrow History -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">My Borrowed Books &amp; History</h3>
                </div>
                <div class="card-body">
                    @if(!$student)
                        <div class="alert alert-warning">
                            <x-icon name="alert" class="mt-0.5 h-4 w-4 shrink-0" />
                            <span>Your account is not linked to a student library profile yet. Please contact the librarian.</span>
                        </div>
                    @elseif($transactions->isEmpty())
                        <p class="py-6 text-center text-sm text-walnut-400 dark:text-walnut-300">You have not borrowed any books yet.</p>
                    @else
                        <div class="table-wrap" tabindex="0" role="region" aria-label="Borrowing history table">
                            <table class="data-table table-stack">
                                <thead>
                                    <tr>
                                        <th>TXN #</th>
                                        <th>Book Title</th>
                                        <th>Author</th>
                                        <th>Borrowed</th>
                                        <th>Due Date</th>
                                        <th>Returned</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($transactions as $txn)
                                        <tr>
                                            <td data-label="TXN #" class="whitespace-nowrap font-mono text-xs">{{ $txn->txn_no }}</td>
                                            <td data-label="Book" class="cell-strong">{{ $txn->book->name ?? 'Archived Book' }}</td>
                                            <td data-label="Author">{{ $txn->book->author ?? '—' }}</td>
                                            <td data-label="Borrowed" class="whitespace-nowrap text-xs">{{ $txn->date_borrowed?->format('M d, Y') ?? $txn->date_borrowed }}</td>
                                            <td data-label="Due" class="whitespace-nowrap text-xs">{{ $txn->due_date?->format('M d, Y') ?? $txn->due_date }}</td>
                                            <td data-label="Returned" class="whitespace-nowrap text-xs">{{ $txn->return_date?->format('M d, Y') ?? '—' }}</td>
                                            <td data-label="Status">
                                                @if($txn->status === 'Returned')
                                                    <span class="badge badge-success">Returned</span>
                                                @elseif($txn->status === 'Overdue')
                                                    <span class="badge badge-danger">Overdue</span>
                                                @else
                                                    <span class="badge badge-warning">Borrowed</span>
                                                @endif
                                                @if($txn->fineAmount() > 0)
                                                    <span class="mt-1 block text-xs font-semibold text-burgundy-600 dark:text-burgundy-300">
                                                        Fine {{ $txn->formattedFine() }} ({{ $txn->overdueDays() }} {{ Str::plural('day', $txn->overdueDays()) }} overdue)
                                                    </span>
                                                @endif
                                                @if($txn->reservation)
                                                    <a href="{{ route('student.reservation.receipt', $txn->reservation->id) }}"
                                                        class="mt-1 inline-flex min-h-11 items-center rounded px-2 text-xs font-semibold sm:min-h-6 sm:px-1 text-brass-700 underline-offset-2 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brass-500/60 dark:text-brass-300">Receipt</a>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <x-borrow-dialog />
</x-app-layout>