<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="mb-1 text-[11px] font-semibold uppercase tracking-[0.18em] text-walnut-400 dark:text-walnut-300">
                    Student Portal
                </p>
                <h2 class="font-serif text-2xl font-semibold leading-tight text-ink dark:text-parchment-50">
                    {{ __("Keats' Library Collection") }}
                </h2>
                <p class="mt-1 text-sm text-walnut-500 dark:text-walnut-200">
                    Welcome back, {{ $user->name }}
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
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-brass-600 px-3 py-1.5 font-semibold text-parchment-50">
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
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="card">
                    <div class="card-body">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-walnut-400 dark:text-walnut-300">Currently Borrowed</p>
                        <p class="mt-1 font-serif text-3xl font-semibold text-brass-700 dark:text-brass-300">{{ $activeLoansCount }}</p>
                        <p class="mt-1 text-xs text-walnut-400 dark:text-walnut-300">Active books checked out</p>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-walnut-400 dark:text-walnut-300">Overdue Books</p>
                        <p class="mt-1 font-serif text-3xl font-semibold {{ $overdueCount > 0 ? 'text-burgundy-600 dark:text-burgundy-400' : 'text-ink dark:text-parchment-50' }}">
                            {{ $overdueCount }}
                        </p>
                        <p class="mt-1 text-xs text-walnut-400 dark:text-walnut-300">Past due date</p>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-walnut-400 dark:text-walnut-300">Books Returned</p>
                        <p class="mt-1 font-serif text-3xl font-semibold text-moss-600 dark:text-moss-400">{{ $returnedCount }}</p>
                        <p class="mt-1 text-xs text-walnut-400 dark:text-walnut-300">Completed borrow history</p>
                    </div>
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
                        <div class="table-wrap">
                            <table class="data-table">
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
                                            <td class="whitespace-nowrap font-mono text-xs">{{ $txn->txn_no }}</td>
                                            <td class="cell-strong">{{ $txn->book->name ?? 'Archived Book' }}</td>
                                            <td>{{ $txn->book->author ?? '—' }}</td>
                                            <td class="whitespace-nowrap text-xs">{{ $txn->date_borrowed?->format('M d, Y') ?? $txn->date_borrowed }}</td>
                                            <td class="whitespace-nowrap text-xs">{{ $txn->due_date?->format('M d, Y') ?? $txn->due_date }}</td>
                                            <td class="whitespace-nowrap text-xs">{{ $txn->return_date?->format('M d, Y') ?? '—' }}</td>
                                            <td>
                                                @if($txn->status === 'Returned')
                                                    <span class="badge badge-success">Returned</span>
                                                @elseif($txn->status === 'Overdue')
                                                    <span class="badge badge-danger">Overdue</span>
                                                @else
                                                    <span class="badge badge-warning">Borrowed</span>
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

            <!-- Library Catalog -->
            <div class="card">
                <div class="card-header">
                    <div>
                        <h3 class="card-title">Library Catalog</h3>
                        <p class="card-subtitle">Browse available titles in the collection.</p>
                    </div>

                    <form method="GET" action="{{ route('student.dashboard') }}" class="flex flex-wrap items-center gap-2">
                        <input type="text" name="search" value="{{ $search }}" placeholder="Search title, author, ISBN…" class="input w-56">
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
                                <div class="flex flex-col justify-between rounded-lg border border-parchment-200 bg-parchment-50/60 p-4 transition hover:border-parchment-300 dark:border-walnut-800 dark:bg-walnut-950/40">
                                    <div>
                                        <div class="flex items-start justify-between gap-2">
                                            <h4 class="font-serif font-semibold text-ink dark:text-parchment-50">{{ $book->name }}</h4>
                                            @if($book->isBorrowed())
                                                <span class="badge badge-warning shrink-0">
                                                    {{ $book->copies > 1 ? 'All '.$book->copies.' on loan' : 'On loan' }}
                                                </span>
                                            @else
                                                <span class="badge badge-success shrink-0">{{ $book->availableCopies() }} of {{ $book->copies }} available</span>
                                            @endif
                                        </div>
                                        <p class="mt-1 text-sm text-walnut-500 dark:text-walnut-200">by {{ $book->author }}</p>
                                    </div>
                                    <div class="mt-4 flex items-center justify-between border-t border-parchment-200/80 pt-3 text-xs text-walnut-400 dark:border-walnut-800 dark:text-walnut-300">
                                        <span>{{ $book->category->name ?? 'Uncategorized' }}</span>
                                        <span class="font-mono">{{ $book->isbn }}</span>
                                    </div>
                                    <div class="mt-3">
                                        @if($book->isBorrowed())
                                            <button type="button" disabled class="btn btn-secondary btn-sm w-full cursor-not-allowed opacity-60">
                                                On Loan
                                            </button>
                                        @elseif($student && $student->isVerified())
                                            <button type="button"
                                                data-borrow-trigger
                                                data-book-id="{{ $book->id }}"
                                                data-book-title="{{ $book->name }}"
                                                class="btn btn-primary btn-sm w-full">
                                                <x-icon name="book" class="h-4 w-4" />
                                                Borrow This Book
                                            </button>
                                        @else
                                            <button type="button" disabled class="btn btn-secondary btn-sm w-full cursor-not-allowed opacity-60"
                                                title="{{ ! $student ? 'Your account is not linked to a student profile yet' : 'Borrowing unlocks after librarian verification' }}">
                                                Borrow This Book
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <x-borrow-dialog />
</x-app-layout>
