@extends('admin.layouts.master')
@section('title')
Users | Index
@endsection

@section('contents')
<div class="page-wrap">
    <div class="page-head">
        <div>
            <div class="page-crumb">
                <a href="{{ route('dashboard') }}">Dashboard</a>
                <span aria-hidden="true">/</span>
                <span>Users</span>
            </div>
            <h1 class="page-title">Library Accounts</h1>
            <p class="page-sub">Administrators and registered borrowers with access to the system.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a class="btn btn-secondary" href="{{ route('user.create', ['role' => 'student']) }}">
                <x-icon name="plus" class="h-4 w-4" />
                Add User
            </a>
            <a class="btn btn-primary" href="{{ route('user.create', ['role' => 'admin']) }}">
                <x-icon name="user" class="h-4 w-4" />
                Add Admin
            </a>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">List of Users</h2>
                <p class="card-subtitle">{{ $users->count() }} {{ Str::plural('account', $users->count()) }}</p>
            </div>

            <form method="GET" action="{{ route('user.index') }}" class="flex flex-wrap items-center gap-2">
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-walnut-300 dark:text-walnut-500">
                        <x-icon name="search" class="h-4 w-4" />
                    </span>
                    <input type="text" name="search" class="input w-56 pl-9 sm:w-64" placeholder="Search name, email, ID…" value="{{ $search ?? '' }}">
                </div>
                <select name="role" class="select w-auto">
                    <option value="">All Roles</option>
                    <option value="admin" {{ ($role ?? '') === 'admin' ? 'selected' : '' }}>Admin</option>
                    <option value="student" {{ ($role ?? '') === 'student' ? 'selected' : '' }}>Student</option>
                </select>
                <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
                @if(!empty($search) || !empty($role))
                    <a href="{{ route('user.index') }}" class="btn btn-ghost btn-sm">Reset</a>
                @endif
            </form>
        </div>

        <div class="card-body">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">User ID</th>
                            <th scope="col">Student ID</th>
                            <th scope="col">Last Name</th>
                            <th scope="col">First Name</th>
                            <th scope="col">Middle Name</th>
                            <th scope="col">Email</th>
                            <th scope="col">Role</th>
                            <th scope="col">Course</th>
                            <th scope="col">Year Level</th>
                            <th scope="col" class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($users as $user)
                            <tr>
                                <td><span class="badge badge-brass">{{ $user->id }}</span></td>
                                <td>
                                    <div class="flex items-center gap-2">
                                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-walnut-500/10 text-[11px] font-semibold uppercase text-walnut-600 dark:bg-walnut-400/15 dark:text-parchment-200">
                                            {{ substr($user->firstname ?? '?', 0, 1) }}{{ substr($user->lastname ?? '', 0, 1) }}
                                        </span>
                                        <span>{{ $user->student_id ?? '—' }}</span>
                                    </div>
                                </td>
                                <td>{{ $user->lastname }}</td>
                                <td>{{ $user->firstname }}</td>
                                <td>{{ $user->middlename ?? '—' }}</td>
                                <td class="text-xs">{{ $user->email }}</td>
                                <td>
                                    <span class="badge {{ $user->role === 'admin' ? 'badge-brass' : 'badge-info' }}">
                                        {{ ucfirst($user->role) }}
                                    </span>
                                </td>
                                <td>{{ $user->course ?? '—' }}</td>
                                <td>{{ $user->year_level ?? '—' }}</td>
                                <td>
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a href="{{ route('user.edit', $user->id) }}"
                                            class="btn btn-secondary btn-icon" title="Edit User" aria-label="Edit {{ $user->firstname }} {{ $user->lastname }}">
                                            <x-icon name="pencil" class="h-4 w-4" />
                                        </a>
                                        @if ($user->role !== 'admin')
                                            <form action="{{ route('user.destroy', $user->id) }}" method="POST" data-confirm="Are you sure you want to delete this user?" data-confirm-ok="Delete">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-icon" title="Delete User" aria-label="Delete {{ $user->firstname }} {{ $user->lastname }}">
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
                                    <x-icon name="user" class="mx-auto mb-2 h-8 w-8 opacity-40" />
                                    No users found.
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
