@extends('admin.layouts.master')
@section('title')
Students | Edit
@endsection
@section('contents')
<div class="main-content app-content">
    <div class="container-fluid">
        <div class="card custom-card">
            <div class="card-header">
                <h4 class="card-title">📝 Edit Student Profile: {{ $student->lastname }}, {{ $student->firstname }}</h4>
            </div>

            <div class="card-body">
                <form method="POST" action="{{ route('student.update', $student->id)}}">
                    @csrf
                    @method('PUT')

                    <h5 class="mb-3 text-primary">Identification & Contact</h5>
                    <div class="row gy-4 mb-4">
                        
                        {{-- Student ID --}}
                        <div class="col-md-6">
                            <label for="student_id" class="form-label">Student ID</label>
                            <input type="text" class="form-control" id="student_id" name="student_id" value="{{ old('student_id', $student->student_id) }}" required>
                            @error('student_id') <span class="text-danger">{{ $message }}</span> @enderror
                        </div>

                        {{-- Email --}}
                        <div class="col-md-6">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email" value="{{ old('email', $student->email) }}" required>
                            @error('email') <span class="text-danger">{{ $message }}</span> @enderror
                        </div>
                    </div>
                    
                    <hr>

                    <h5 class="mb-3 text-primary">Personal Details</h5>
                    <div class="row gy-4 mb-4">
                        
                        {{-- Last Name --}}
                        <div class="col-md-4">
                            <label for="lastname" class="form-label">Last Name</label>
                            <input type="text" class="form-control" id="lastname" name="lastname" value="{{ old('lastname', $student->lastname) }}" required>
                            @error('lastname') <span class="text-danger">{{ $message }}</span> @enderror
                        </div>

                        {{-- First Name --}}
                        <div class="col-md-4">
                            <label for="firstname" class="form-label">First Name</label>
                            <input type="text" class="form-control" id="firstname" name="firstname" value="{{ old('firstname', $student->firstname) }}" required>
                            @error('firstname') <span class="text-danger">{{ $message }}</span> @enderror
                        </div>

                        {{-- Middle Name --}}
                        <div class="col-md-4">
                            <label for="middlename" class="form-label">Middle Name</label>
                            <input type="text" class="form-control" id="middlename" name="middlename" value="{{ old('middlename', $student->middlename) }}">
                            @error('middlename') <span class="text-danger">{{ $message }}</span> @enderror
                        </div>
                    </div>
                    
                    <hr>

                    <h5 class="mb-3 text-primary">Academic Details</h5>
                    <div class="row gy-4">

                        {{-- Course --}}
                        <div class="col-md-6">
                            <label for="course" class="form-label">Course</label>
                            <input type="text" class="form-control" id="course" name="course" value="{{ old('course', $student->course) }}" required>
                            @error('course') <span class="text-danger">{{ $message }}</span> @enderror
                        </div>

                        {{-- Year Level --}}
                        <div class="col-md-6">
                            <label for="year_level" class="form-label">Year Level</label>
                            <input type="number" class="form-control" id="year_level" name="year_level" value="{{ old('year_level', $student->year_level) }}" required>
                            @error('year_level') <span class="text-danger">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="mt-4 d-flex justify-content-between">
                        <a href="{{ route('student.index') }}" class="btn btn-secondary">
                            Back to Students
                        </a>

                        <button type="submit" class="btn btn-primary">
                            Update Student
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection