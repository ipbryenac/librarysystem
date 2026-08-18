@extends('admin.layouts.master')
@section('title')
Users | Index
@endsection
@section('contents')
    <div class="main-content app-content">
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card custom-card">
                    <div class="card-header justify-content-between">
                        <div class="card-title">List of Users</div>
                        <div class="prism-toggle">
                            <a class="btn btn-sm btn-primary-light" href="{{ route('user.create') }}">
                                Register a New User
                                <i class="ri-code-line ms-2 d-inline-block align-middle"></i>
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table text-nowrap">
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
                                        <th scope="col">Created At</th>
                                        <th scope="col">Update at</th>
                                        <th scope="col">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($users as $user)
                                    <tr>
                                        <!-- <th scope="row">
                                            <input class="form-check-input" type="checkbox" id="checkboxNoLabel1" value="" aria-label="...">
                                        </th> -->
                                        <td><span class="badge bg-primary-transparent">{{ $user->id }}</span></td>
                                        
                                       <td><span class="avatar avatar-xs me-2 online avatar-rounded">
                                                <img src="{{('backend/assets/images/faces/3.jpg') }}" alt="img" />
                                            </span>{{ $user->student_id }}</td>
                                        <td>{{ $user->lastname }}</td>
                                        <td>{{ $user->firstname }}</td>
                                        <td>{{ $user->middlename }}</td>
                                        <td>{{ $user->email }}</td>
                                        <td>{{ $user->role }}</td>
                                        <td>{{ $user->course }}</td>
                                        <td>{{ $user->year_level}}</td> 
                                        <td>{{ $user->created_at }}</td>
                                        <td>{{ $user->updated_at }}</td>
                                        <td>
                                            <div class="hstack gap-2 fs-15p">
                                                <a href="{{ route('user.edit', $user->id) }}"
                                                    class="btn btn-icon btn-sm btn-success">
                                                    <i class="ri-edit-line"></i>    
                                                </a>
                                                @if ($user->role !== 'admin')
                                                <form action="{{ route('user.destroy', $user->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this user?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    
                                                    <button type="submit" class="btn btn-icon btn-sm btn-danger fs-14 lh-1">
                                                    <i class="ri-delete-bin-5-line"></i>
                                                    </button>
                                            </form>
                                            @endif
                                            </div>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>


    </div>

    @endsection