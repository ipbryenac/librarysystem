@extends('admin.layouts.master')
@section('title')
Students | Edit
@endsection

@section('contents')
<div class="page-wrap">
    <div class="page-head">
        <div>
            <div class="page-crumb">
                <a href="{{ route('dashboard') }}">Dashboard</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('student.index') }}">Students</a>
                <span aria-hidden="true">/</span>
                <span>Edit</span>
            </div>
            <h1 class="page-title">Edit Student Profile</h1>
            <p class="page-sub">{{ $student->lastname }}, {{ $student->firstname }}</p>
        </div>
        <a href="{{ route('student.index') }}" class="btn btn-secondary">
            <x-icon name="arrow-left" class="h-4 w-4" />
            Back to Students
        </a>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Borrower Record</h2>
        </div>

        <div class="card-body">
            <form method="POST" action="{{ route('student.update', $student->id) }}">
                @csrf
                @method('PUT')

                <p class="section-label">Identification &amp; Contact</p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="student_id" class="label">Student ID</label>
                        <input type="text" class="input" id="student_id" name="student_id" value="{{ old('student_id', $student->student_id) }}" required>
                        @error('student_id') <span class="error-text">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="email" class="label">Email</label>
                        <input type="email" class="input" id="email" name="email" value="{{ old('email', $student->email) }}" required>
                        @error('email') <span class="error-text">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="divider"></div>

                <p class="section-label">Personal Details</p>
                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label for="lastname" class="label">Last Name</label>
                        <input type="text" class="input" id="lastname" name="lastname" value="{{ old('lastname', $student->lastname) }}" required>
                        @error('lastname') <span class="error-text">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="firstname" class="label">First Name</label>
                        <input type="text" class="input" id="firstname" name="firstname" value="{{ old('firstname', $student->firstname) }}" required>
                        @error('firstname') <span class="error-text">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="middlename" class="label">Middle Name</label>
                        <input type="text" class="input" id="middlename" name="middlename" value="{{ old('middlename', $student->middlename) }}">
                        @error('middlename') <span class="error-text">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="divider"></div>

                <p class="section-label">Academic Details</p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="course" class="label">Course</label>
                        <input type="text" class="input" id="course" name="course" value="{{ old('course', $student->course) }}" required>
                        @error('course') <span class="error-text">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label for="year_level" class="label">Year Level</label>
                        <input type="number" class="input" id="year_level" name="year_level" value="{{ old('year_level', $student->year_level) }}" required>
                        @error('year_level') <span class="error-text">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="mt-8 flex flex-wrap items-center justify-between gap-3">
                    <a href="{{ route('student.index') }}" class="btn btn-secondary">
                        <x-icon name="arrow-left" class="h-4 w-4" />
                        Back to Students
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <x-icon name="check" class="h-4 w-4" />
                        Update Student
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
