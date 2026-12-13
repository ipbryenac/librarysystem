@extends('admin.layouts.master')
@section('title')
Students | Index
@endsection

@section('contents')
<div class="page-wrap">
    <div class="page-head">
        <div>
            <div class="page-crumb">
                <a href="{{ route('dashboard') }}">Dashboard</a>
                <span aria-hidden="true">/</span>
                <span>Students</span>
            </div>
            <h1 class="page-title">Registered Borrowers</h1>
            <p class="page-sub">The readers entitled to draw from the collection.</p>
        </div>
        <a class="btn btn-primary" href="{{ route('student.create') }}">
            <x-icon name="plus" class="h-4 w-4" />
            Add New Student
        </a>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">List of Students</h2>
                <p class="card-subtitle">{{ $students->count() }} {{ Str::plural('borrower', $students->count()) }}</p>
            </div>

            <form method="GET" action="{{ route('student.index') }}" class="flex flex-wrap items-center gap-2">
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-walnut-300 dark:text-walnut-500">
                        <x-icon name="search" class="h-4 w-4" />
                    </span>
                    <input type="text" name="search" class="input w-56 pl-9 sm:w-64" placeholder="Search ID, name, course…" value="{{ $search ?? '' }}">
                </div>
                <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
                @if(!empty($search))
                    <a href="{{ route('student.index') }}" class="btn btn-ghost btn-sm">Reset</a>
                @endif
            </form>
        </div>

        <div class="card-body">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Student ID</th>
                            <th scope="col">Last Name</th>
                            <th scope="col">First Name</th>
                            <th scope="col">Middle Name</th>
                            <th scope="col">Email</th>
                            <th scope="col">Course</th>
                            <th scope="col">Year Level</th>
                            <th scope="col">Active Loans</th>
                            <th scope="col" class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($students as $student)
                            <tr>
                                <td>
                                    <div class="flex flex-col items-start gap-1">
                                        <span class="badge badge-brass">{{ $student->student_id }}</span>
                                        @if($student->isPendingVerification())
                                            <span class="badge badge-warning">ID pending</span>
                                        @elseif($student->isRejected())
                                            <span class="badge badge-danger">ID rejected</span>
                                        @elseif($student->hasRegistrationDocument())
                                            <span class="badge badge-success">ID verified</span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <div class="flex items-center gap-2">
                                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-walnut-500/10 text-[11px] font-semibold uppercase text-walnut-600 dark:bg-walnut-400/15 dark:text-parchment-200">
                                            {{ substr($student->firstname ?? '?', 0, 1) }}{{ substr($student->lastname ?? '', 0, 1) }}
                                        </span>
                                        <span class="cell-strong">{{ $student->lastname }}</span>
                                    </div>
                                </td>
                                <td>{{ $student->firstname }}</td>
                                <td>{{ $student->middlename ?? '—' }}</td>
                                <td class="max-w-[13rem] break-all text-xs">{{ $student->email }}</td>
                                <td>{{ $student->course ?? '—' }}</td>
                                <td>{{ $student->year_level ?? '—' }}</td>
                                <td>
                                    <span class="badge {{ $student->active_transactions_count > 0 ? 'badge-warning' : 'badge-neutral' }}">
                                        {{ $student->active_transactions_count }} active / {{ $student->transactions_count }} total
                                    </span>
                                </td>
                                <td>
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a href="{{ route('student.verification', $student->id) }}"
                                            class="btn btn-soft-primary btn-icon" title="Review registration document" aria-label="Review registration for {{ $student->firstname }} {{ $student->lastname }}">
                                            <x-icon name="shield-check" class="h-4 w-4" />
                                        </a>

                                        <a href="{{ route('student.edit', $student->id) }}"
                                            class="btn btn-secondary btn-icon" title="Edit Student" aria-label="Edit {{ $student->firstname }} {{ $student->lastname }}">
                                            <x-icon name="pencil" class="h-4 w-4" />
                                        </a>

                                        <form action="{{ route('student.destroy', $student->id) }}" method="POST" data-confirm="Are you sure you want to delete this student?" data-confirm-ok="Delete">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-icon" title="Delete Student" aria-label="Delete {{ $student->firstname }} {{ $student->lastname }}">
                                                <x-icon name="trash" class="h-4 w-4" />
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="py-10 text-center text-walnut-400 dark:text-walnut-300">
                                    <x-icon name="users" class="mx-auto mb-2 h-8 w-8 opacity-40" />
                                    No students found.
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
