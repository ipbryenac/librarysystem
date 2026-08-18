@extends('admin.layouts.master')
@section('title')
Transactions | Index
@endsection
@section('contents')

    <div class="main-content app-content">
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card custom-card">
                    <div class="card-header justify-content-between">
                        <div class="card-title">List of Transactions</div>
                        <div class="prism-toggle">
                            <a class="btn btn-sm btn-primary-light" href="{{ route('transaction.create') }}">
                                Add New Transaction
                                <i class="ri-code-line ms-2 d-inline-block align-middle"></i>
                            </a>
                        </div>
                        </div>

                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table text-nowrap">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th scope="col">Transaction Number</th>
                                        <th scope="col">Student Name</th>
                                        <th scope="col">Book Title</th>
                                        <th scope="col">By</th>
                                        <th scope="col">Date Added</th>
                                        <th scope="col">Date Borrowed</th>
                                        <th scope="col">Due Date</th>
                                        <th scope="col">Update at</th>
                                        <th scope="col">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($transactions as $transaction)
                                    <tr>
                                        <td>{{ $transaction->id }}</td>
                                        <td>{{ $transaction->txn_no }}</td>
                                        <td>{{ $transaction->student->firstname }} {{ $transaction->student->lastname }}</td>
                                        <td>{{ $transaction->book->name }}</td>
                                        <td>{{ $transaction->by }}</td>
                                        <td>{{ $transaction->date_added }}</td>
                                        <td>{{ $transaction->date_borrowed }}</td>
                                        <td>{{ $transaction->due_date }}</td>
                                        <td>{{ $transaction->updated_at }}</td>
                                        <td>
                                            <div class="hstack gap-2 fs-15p">
                                                <a href="{{ route('transaction.edit', $transaction->id) }}"
                                                    class="btn btn-icon btn-sm btn-success">
                                                    <i class="ri-edit-line"></i>    
                                                </a>

                                                <form action="{{ route('transaction.destroy', $transaction->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this transaction?');">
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
</div>
@endsection