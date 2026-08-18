@extends('admin.layouts.master')
@section('title')
Students | Index
@endsection
@section('contents')
    <div class="main-content app-content">
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card custom-card">
                    <div class="card-header justify-content-between">
                        <div class="card-title">List of Students</div>
                        <div class="prism-toggle">
                            <a class="btn btn-sm btn-primary-light" href="{{ route('student.create') }}">
                                Add New Students
                                <i class="ri-code-line ms-2 d-inline-block align-middle"></i>
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table text-nowrap">
                                <thead>
                                    <tr>
                                        <th scope="col">Student ID</th>
                                        <th scope="col">Last Name</th>
                                        <th scope="col">First Name</th>
                                        <th scope="col">Middle Name</th>
                                        <th scope="col">Email</th>
                                        <th scope="col">Course</th>
                                        <th scope="col">Year Level</th>
                                        <th scope="col">Created At</th>
                                        <th scope="col">Update at</th>
                                        <th scope="col">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($students as $student)
                                    <tr>
                                        <!-- <th scope="row">
                                            <input class="form-check-input" type="checkbox" id="checkboxNoLabel1" value="" aria-label="...">
                                        </th> -->
                                        <td><span class="badge bg-primary-transparent">{{ $student->student_id }}</span></td>

                                        <td><span class="avatar avatar-xs me-2 online avatar-rounded">
                                                <img src="{{('backend/assets/images/faces/3.jpg') }}" alt="img" />
                                            </span>{{ $student->lastname }}</td>
                                        <td>{{ $student->firstname }}</td>
                                        <td>{{ $student->middlename }}</td>
                                        <td>{{ $student->email }}</td>
                                        <td>{{ $student->course }}</td>
                                        <td>{{ $student->year_level}}</td>
                                        <td>{{ $student->created_at }}</td>
                                        <td>{{ $student->updated_at }}</td>
                                        <td>
                                            <div class="hstack gap-2 fs-15p">
                                                <a href="{{ route('student.edit', $student->id) }}"
                                                    class="btn btn-icon btn-sm btn-success">
                                                    <i class="ri-edit-line"></i>    
                                                </a>

                                                <form action="{{ route('student.destroy', $student->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this student?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    
                                                    <button type="submit" class="btn btn-icon btn-sm btn-danger fs-14 lh-1">
                                                    <i class="ri-delete-bin-5-line"></i>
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
            </div>
        </div>


    </div>

    @endsection