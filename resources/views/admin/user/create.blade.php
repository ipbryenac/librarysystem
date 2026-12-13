@extends('admin.layouts.master')

@section('title')
Library | Register New User
@endsection

@section('contents')
@php
    $selectedRole = old('role', $defaultRole ?? 'student');
@endphp
<div class="page-wrap">
    <div class="page-head">
        <div>
            <div class="page-crumb">
                <a href="{{ route('dashboard') }}">Dashboard</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('user.index') }}">Users</a>
                <span aria-hidden="true">/</span>
                <span>Register</span>
            </div>
            <h1 class="page-title" id="user-form-title">
                {{ $selectedRole === 'admin' ? 'Register New Administrator' : 'Add New User' }}
            </h1>
            <p class="page-sub">Open a new account and assign it the right level of access.</p>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Account Record</h2>
        </div>

        <div class="card-body">
            <form method="POST" action="{{ route('user.store') }}">
                @csrf

                <p class="section-label">Account Details</p>
                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label for="role" class="label">Role</label>
                        <select name="role" id="role" class="select" required>
                            <option value="student" {{ $selectedRole === 'student' ? 'selected' : '' }}>Student</option>
                            <option value="admin" {{ $selectedRole === 'admin' ? 'selected' : '' }}>Administrator</option>
                        </select>
                        @error('role') <span class="error-text">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="email" class="label">Email</label>
                        <input id="email" class="input" type="email" name="email" value="{{ old('email') }}" required />
                        @error('email') <span class="error-text">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="password" class="label">Password <span class="font-normal text-walnut-400">(optional)</span></label>
                        <input id="password" class="input" type="password" name="password" placeholder="Defaults to password123" />
                        @error('password') <span class="error-text">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="divider"></div>

                <p class="section-label">Personal Details</p>
                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label for="firstname" class="label">First Name</label>
                        <input id="firstname" class="input" type="text" name="firstname" value="{{ old('firstname') }}" required />
                        @error('firstname') <span class="error-text">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="middlename" class="label">Middle Name <span class="font-normal text-walnut-400">(optional)</span></label>
                        <input id="middlename" class="input" type="text" name="middlename" value="{{ old('middlename') }}" />
                        @error('middlename') <span class="error-text">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="lastname" class="label">Last Name</label>
                        <input id="lastname" class="input" type="text" name="lastname" value="{{ old('lastname') }}" required />
                        @error('lastname') <span class="error-text">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div id="student-fields-section">
                    <div class="divider"></div>

                    <p class="section-label">Student Academic Details</p>
                    <div class="grid gap-4 sm:grid-cols-3">
                        <div>
                            <label for="student_id" class="label">Student ID</label>
                            <input id="student_id" class="input student-required-input" type="text" name="student_id" value="{{ old('student_id') }}" />
                            @error('student_id') <span class="error-text">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label for="course" class="label">Course</label>
                            <input id="course" class="input student-required-input" type="text" name="course" value="{{ old('course') }}" placeholder="e.g. BSCS" />
                            @error('course') <span class="error-text">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label for="year_level" class="label">Year Level</label>
                            <input id="year_level" class="input student-required-input" type="number" min="1" max="6" name="year_level" value="{{ old('year_level') }}" />
                            @error('year_level') <span class="error-text">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </div>

                <div class="mt-8 flex flex-wrap items-center justify-between gap-3">
                    <a href="{{ route('user.index') }}" class="btn btn-secondary">
                        <x-icon name="arrow-left" class="h-4 w-4" />
                        Back to Users
                    </a>
                    <button type="submit" class="btn btn-primary" id="user-submit-btn">
                        {{ $selectedRole === 'admin' ? 'Register Admin' : 'Register User' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const roleSelect = document.getElementById('role');
    const studentSection = document.getElementById('student-fields-section');
    const studentInputs = document.querySelectorAll('.student-required-input');
    const formTitle = document.getElementById('user-form-title');
    const submitBtn = document.getElementById('user-submit-btn');

    function syncRoleFields() {
        const isStudent = roleSelect.value === 'student';
        studentSection.style.display = isStudent ? '' : 'none';
        studentInputs.forEach(input => {
            input.disabled = !isStudent;
            input.required = isStudent;
        });
        formTitle.textContent = isStudent ? 'Add New User' : 'Register New Administrator';
        submitBtn.textContent = isStudent ? 'Register User' : 'Register Admin';
    }

    roleSelect.addEventListener('change', syncRoleFields);
    syncRoleFields();
});
</script>
@endpush
