@extends('admin.layouts.master')

@section('title')
Library | Edit User 
@endsection

@section('contents')
<div class="main-content app-content">
    <div class="container-fluid">
        <div class="card custom-card">
            <div class="card-header">
                <h4 class="card-title">📝 Edit User Information</h4>
            </div>
            
            <div class="card-body">
                <form method="POST" action="{{ route('user.update', $user->id) }}">
                    @csrf
                    @method('PUT')

                    <h5 class="mb-3 text-primary">System Details</h5>
                    <div class="row mb-4">
                        
                        <div class="col-md-6">
                            <label for="student_id" class="form-label">Student ID</label>
                            <input type="text" id="student_id_display" class="form-control" value="{{ old('student_id', $user->student_id) }}" />
                            <input type="hidden" name="student_id" value="{{ old('student_id', $user->student_id) }}" />
                            @error('student_id') <span class="text-danger">{{ $message }}</span> @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="role_display" class="form-label">Assigned Role</label>
                            <input type="text" id="role_display" class="form-control" value="{{ strtoupper(old('role', $user->role)) }}" disabled />
                            <p class="text-muted mt-1 small">Role is determined by the email domain.</p>
                        </div>
                    </div>

                    <hr>

                    <h5 class="mb-3 text-primary">Personal Details</h5>
                    <div class="row mb-4">
                        
                        <div class="col-md-4">
                            <x-input-label for="firstname" :value="__('First Name')" />
                            <x-text-input id="firstname" class="block mt-1 w-full" type="text" name="firstname" :value="old('firstname', $user->firstname)" required autofocus autocomplete="firstname" />
                            <x-input-error :messages="$errors->get('firstname')" class="mt-2" />
                        </div>
                        
                        <div class="col-md-4">
                            <x-input-label for="middlename" :value="__('Middle Name')" />
                            <x-text-input id="middlename" class="block mt-1 w-full" type="text" name="middlename" :value="old('middlename', $user->middlename)" nullable autofocus autocomplete="middlename" />
                            <x-input-error :messages="$errors->get('middlename')" class="mt-2" />
                        </div>
                        
                        <div class="col-md-4">
                            <x-input-label for="lastname" :value="__('Last Name')" />
                            <x-text-input id="lastname" class="block mt-1 w-full" type="text" name="lastname" :value="old('lastname', $user->lastname)" required autofocus autocomplete="lastname" />
                            <x-input-error :messages="$errors->get('lastname')" class="mt-2" />
                        </div>
                    </div>

                    <hr>

                    <h5 class="mb-3 text-primary">Academic & Contact</h5>
                    <div class="row mb-4">
                        
                        <div class="col-md-4">
                            <x-input-label for="course" :value="__('Course')" />
                            <x-text-input id="course" class="block mt-1 w-full" type="text" name="course" :value="old('course', $user->course)" required autofocus autocomplete="course" />
                            <x-input-error :messages="$errors->get('course')" class="mt-2" />
                        </div>
                        
                        <div class="col-md-4">
                            <x-input-label for="year_level" :value="__('Year Level')" />
                            <x-text-input id="year_level" class="block mt-1 w-full" type="number" name="year_level" :value="old('year_level', $user->year_level)" required autofocus autocomplete="year_level" />
                            <x-input-error :messages="$errors->get('year_level')" class="mt-2" />
                        </div>

                        <div class="col-md-4">
                            <x-input-label for="email" :value="__('Email')" />
                            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email', $user->email)" required autocomplete="username" />
                            <p class="text-muted mt-1 small">Changing the email will change the user role upon save.</p>
                            <x-input-error :messages="$errors->get('email')" class="mt-2" />
                        </div>
                    </div>

                    <div class="mt-4 d-flex justify-content-between">
                        <a href="{{ route('user.index') }}" class="btn btn-secondary">
                            Back to Users
                        </a>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection