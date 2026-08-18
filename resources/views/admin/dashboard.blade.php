@extends('admin.layouts.master')
@section('title')
Library | Dashboard
@endsection
@section('contents')
<div class="main-content app-content">
    <div class="container-fluid">

        <!-- Start::page-header -->
        <div class="d-flex align-items-center justify-content-between page-header-breadcrumb flex-wrap gap-2">
            <div>
                <nav>
                    <ol class="breadcrumb mb-1">
                        <li class="breadcrumb-item">
                            <a href="javascript:void(0);">
                                Dashboard
                            </a>
                        </li>
                        <li class="breadcrumb-item active" aria-current="page">Library</li>
                    </ol>
                </nav>
                <h1 class="page-title fw-medium fs-18 mb-0">Library Management</h1>
            </div>
            <div class="btn-list">
                <button class="btn btn-white btn-wave">
                    <i class="ri-filter-3-line align-middle me-1 lh-1"></i> Filter
                </button>
                <button class="btn btn-primary btn-wave me-0">
                    <i class="ri-share-forward-line me-1"></i> Share
                </button>
            </div>
        </div>
        <!-- End::page-header -->

        <!-- Start::Row-1 -->
        <div class="row">
            <div class="col-xxl-8">
                <div class="row">
                    <!-- Total Books -->
                    <div class="col-xl-4">
                        <div class="card custom-card">
                            <div class="card-body flex-fill">
                                <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between">
                                    <div>
                                        <p class="flex-fill fs-15 fw-medium mb-1 text-primary2">Total Books</p>
                                        <p class="mb-2 fs-24 fw-medium">12,457</p>
                                        <div class="flex-between">
                                            <span class="text-muted fs-12">Available</span>
                                            <span class="text-success d-inline-block"><i class="bi bi-arrow-up-right me-1 fs-10"></i>2.5%</span>
                                        </div>
                                    </div>
                                    <div class="align-self-center ms-auto">
                                        <span class="avatar avatar-md bg-transparent text-primary2"><i class="ri-book-line fs-25 lh-1"></i></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Total Borrowers -->
                    <div class="col-xl-4">
                        <div class="card custom-card">
                            <div class="card-body flex-fill">
                                <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between">
                                    <div>
                                        <p class="flex-fill fs-15 fw-medium mb-1 text-info">Borrowers</p>
                                        <p class="mb-2 fs-24 fw-medium">4,235</p>
                                        <div class="flex-between">
                                            <span class="text-muted fs-12">Active Members</span>
                                            <span class="text-success d-inline-block"><i class="bi bi-arrow-up-right me-1 fs-10"></i>1.8%</span>
                                        </div>
                                    </div>
                                    <div class="align-self-center ms-auto">
                                        <span class="avatar avatar-md bg-transparent text-info"><i class="ri-user-line fs-25 lh-1"></i></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Total Loans -->
                    <div class="col-xl-4">
                        <div class="card custom-card">
                            <div class="card-body flex-fill">
                                <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between">
                                    <div>
                                        <p class="flex-fill fs-15 fw-medium mb-1 text-primary">Loans Today</p>
                                        <p class="mb-2 fs-24 fw-medium">1,231</p>
                                        <div class="flex-between">
                                            <span class="text-muted fs-12">Returned</span>
                                            <span class="text-danger d-inline-block"><i class="bi bi-arrow-down-right me-1 fs-10"></i>0.9%</span>
                                        </div>
                                    </div>
                                    <div class="align-self-center ms-auto">
                                        <span class="avatar avatar-md bg-transparent text-primary"><i class="ri-stack-line fs-25 lh-1"></i></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Overdue Books -->
                    <div class="col-xl-4">
                        <div class="card custom-card">
                            <div class="card-body flex-fill">
                                <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between">
                                    <div>
                                        <p class="flex-fill fs-15 fw-medium mb-1 text-dark">Overdue</p>
                                        <p class="mb-2 fs-24 fw-medium">124</p>
                                        <div class="flex-between">
                                            <span class="text-muted fs-12">Last Week</span>
                                            <span class="text-danger d-inline-block"><i class="bi bi-arrow-down-right me-1 fs-10"></i>5.6%</span>
                                        </div>
                                    </div>
                                    <div class="align-self-center ms-auto">
                                        <span class="avatar avatar-md bg-transparent text-dark"><i class="ri-error-warning-line fs-25 lh-1"></i></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Reserved Books -->
                    <div class="col-xl-4">
                        <div class="card custom-card">
                            <div class="card-body flex-fill">
                                <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between">
                                    <div>
                                        <p class="flex-fill fs-15 fw-medium mb-1 text-danger">Reserved</p>
                                        <p class="mb-2 fs-24 fw-medium">563</p>
                                        <div class="flex-between">
                                            <span class="text-muted fs-12">Pending Pickup</span>
                                            <span class="text-success d-inline-block"><i class="bi bi-arrow-up-right me-1 fs-10"></i>3.1%</span>
                                        </div>
                                    </div>
                                    <div class="align-self-center ms-auto">
                                        <span class="avatar avatar-md bg-transparent text-danger"><i class="ri-bookmark-line fs-25 lh-1"></i></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Library Staff -->
                    <div class="col-xl-4">
                        <div class="card custom-card">
                            <div class="card-body flex-fill">
                                <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between">
                                    <div>
                                        <p class="flex-fill fs-15 fw-medium mb-1 text-secondary">Staff</p>
                                        <p class="mb-2 fs-24 fw-medium">23</p>
                                        <div class="flex-between">
                                            <span class="text-muted fs-12">Active Today</span>
                                            <span class="text-success d-inline-block"><i class="bi bi-arrow-up-right me-1 fs-10"></i>0.5%</span>
                                        </div>
                                    </div>
                                    <div class="align-self-center ms-auto">
                                        <span class="avatar avatar-md bg-transparent text-secondary"><i class="ri-team-line fs-25 lh-1"></i></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Device / Library Analytics -->
            <div class="col-xxl-4">
                <div class="card custom-card overflow-hidden">
                    <div class="card-header justify-content-between">
                        <div class="card-title"> 
                            Borrowing Devices
                        </div>
                        <a href="javascript:void(0);" class="btn btn-light btn-sm text-muted">
                            View All
                        </a>
                    </div>
                    <div class="card-body p-0">
                        <div class="row p-3">
                            <div class="col-xl-5 px-0">
                                <div id="borrow-on-device"></div>
                            </div>
                            <div class="col-xl-7">
                                <ul class="list-group list-group-flush border border-top mt-3">
                                    <li class="list-group-item">
                                        <div class="d-flex align-items-start justify-content-between">
                                            <div class="session-type lh-1 mobile">
                                                <div class="fw-medium mb-1">Desktop</div>
                                                <span class="fs-12 text-muted">Used By<span class="text-success fs-12 ms-1 fw-medium d-inline-block">1.67%</span></span>
                                            </div>
                                            <div class="lh-1 text-end">
                                                <span class="d-block fs-12 text-muted mb-1">Total Loans</span>
                                                <span class="d-block fw-semibold mb-0">1,754</span>
                                            </div>
                                        </div>
                                    </li>
                                    <li class="list-group-item">
                                        <div class="d-flex align-items-start justify-content-between">
                                            <div class="session-type lh-1 tablet">
                                                <div class="fw-medium mb-1">Tablet</div>
                                                <span class="fs-12 text-muted">Used By<span class="text-success fs-12 ms-1 fw-medium d-inline-block">0.46%</span></span>
                                            </div>
                                            <div class="lh-1 text-end">
                                                <span class="d-block fs-12 text-muted mb-1">Total Loans</span>
                                                <span class="d-block fw-semibold mb-0">1,234</span>
                                            </div>
                                        </div>
                                    </li>
                                    <li class="list-group-item">
                                        <div class="d-flex align-items-start justify-content-between">
                                            <div class="session-type lh-1 desktop">
                                                <div class="fw-medium mb-1">Mobile</div>
                                                <span class="fs-12 text-muted">Used By<span class="text-danger fs-12 ms-1 fw-medium d-inline-block">3.43%</span></span>
                                            </div>
                                            <div class="lh-1 text-end">
                                                <span class="d-block fs-12 text-muted mb-1">Total Loans</span>
                                                <span class="d-block fw-semibold mb-0">878</span>
                                            </div>
                                        </div>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- End::Row-1 -->

        <!-- Start::Row-2 -->
        <div class="row">
            <!-- Suggestions -> New Arrivals -->
            <div class="col-xxl-3">
                <div class="card custom-card">
                    <div class="card-header justify-content-between">
                        <div class="card-title">
                            New Arrivals
                        </div>
                        <a href="javascript:void(0);" class="btn btn-light btn-sm text-muted">
                            View All
                        </a>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled personal-favourite mb-0">
                            <li>
                                <div class="d-flex align-items-center">
                                    <div class="flex-fill">
                                        <span class="fw-medium d-block mb-0">The Complete Works of William Shakespeare</span>
                                        <span class="text-muted d-block fs-12">by William Shakespeare</span>
                                    </div>
                                    <div>
                                        <button type="button" class="btn btn-sm btn-primary">Add to Shelf</button>
                                    </div>
                                </div>
                            </li>
                            <li>
                                <div class="d-flex align-items-center">
                                    <div class="flex-fill">
                                        <span class="fw-medium d-block mb-0">Dracula</span>
                                        <span class="text-muted d-block fs-12">by Bram Stoker</span>
                                    </div>
                                    <div>
                                        <button type="button" class="btn btn-sm btn-primary">Add to Shelf</button>
                                    </div>
                                </div>
                            </li>
                            <li>
                                <div class="d-flex align-items-center">
                                    <div class="flex-fill">
                                        <span class="fw-medium d-block mb-0">The Eve of Saint Agnes</span>
                                        <span class="text-muted d-block fs-12">by John Keats</span>
                                    </div>
                                    <div>
                                        <button type="button" class="btn btn-sm btn-primary">Add to Shelf</button>
                                    </div>
                                </div>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
            <!-- Audience Stats -> Borrowing Stats -->
            <div class="col-xxl-6">
                <div class="card custom-card">
                    <div class="card-header justify-content-between flex-wrap">
                        <div class="card-title">
                            Borrowing Statistics
                        </div>
                        <div class="d-flex gap-2">
                            <div class="btn btn-outline-light border btn-full btn-sm">Today</div>
                            <div class="btn btn-outline-light border btn-full btn-sm">Weekly</div>
                            <div class="btn btn-light border btn-full btn-sm">Yearly</div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div id="borrowing-stats" class=""></div>
                    </div>
                </div>
            </div>
            <!-- Requests -->
            <div class="col-xxl-3">
                <div class="card custom-card">
                    <div class="card-header justify-content-between">
                        <div class="card-title">
                            Loan Requests
                        </div>
                        <a href="javascript:void(0);" class="btn btn-light btn-sm text-muted">
                            View All
                        </a>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled personal-favourite mb-0">
                            <li>
                                <div class="d-flex align-items-center">
                                    <div class="flex-fill text-truncate">
                                        <span class="fw-medium d-block mb-0">Fretchelyn Espatero</span>
                                        <span class="text-muted d-block fs-12 w-75 text-truncate">requests "Pride and Prejudice"</span>
                                    </div>
                                    <div class="btn-list text-nowrap">
                                        <button type="button" class="btn btn-icon btn-sm btn-success-light">
                                            <i class="ri-check-line"></i>
                                        </button>
                                        <button type="button" class="btn btn-icon btn-sm btn-danger-light me-0">
                                            <i class="ri-close-line"></i>
                                        </button>
                                    </div>
                                </div>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        <!-- End::Row-2 -->

        <!-- Start::Row-3 -->
        <div class="row">
            <div class="col-xl-12">
                <div class="card custom-card">
                    <div class="card-header justify-content-between">
                        <div class="card-title">
                            Recent Loans
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <div>
                                <input class="form-control form-control-sm" type="text" placeholder="Search Here">
                            </div>
                            <div class="dropdown">
                                <a href="javascript:void(0);" class="btn btn-primary btn-sm btn-wave waves-effect waves-light" data-bs-toggle="dropdown" aria-expanded="false"> Sort By<i class="ri-arrow-down-s-line align-middle ms-1 d-inline-block"></i> 
                                </a>
                                <ul class="dropdown-menu" role="menu">
                                    <li><a class="dropdown-item" href="javascript:void(0);">New</a></li>
                                    <li><a class="dropdown-item" href="javascript:void(0);">Popular</a></li>
                                    <li><a class="dropdown-item" href="javascript:void(0);">Due Soon</a></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table text-nowrap table-bordered">
                                <thead>
                                    <tr>
                                        <th scope="col">Date</th>
                                        <th scope="col">Book</th>
                                        <th scope="col">Borrower</th>
                                        <th scope="col">Due Date</th>
                                        <th scope="col">Status</th>
                                        <th scope="col">Copies</th>
                                        <th scope="col">Returned (%)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>2024-02-15</td>
                                        <td>Candide</td>
                                        <td>Prince Bryan Dandin</td>
                                        <td>2025-12-01</td>
                                        <td><span class="badge bg-success">Returned</span></td>
                                        <td>1</td>
                                        <td>100%</td>
                                    </tr>
                                    <tr>
                                        <td>2025-02-14</td>
                                        <td>Piers the Ploughman</td>
                                        <td>Prince Bryan Dandin</td>
                                        <td>2025-12-01</td>
                                        <td><span class="badge bg-warning">Pending</span></td>
                                        <td>1</td>
                                        <td>0%</td>
                                    </tr>
                                    <tr>
                                        <td>2024-02-13</td>
                                        <td>Iliad</td>
                                        <td>John Keats</td>
                                        <td>2025-12-05</td>
                                        <td><span class="badge bg-danger">Overdue</span></td>
                                        <td>1</td>
                                        <td>0%</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="card-footer border-top-0"> 
                        <div class="d-flex align-items-center"> 
                            <div> Showing 3 Entries <i class="bi bi-arrow-right ms-2 fw-semibold"></i> </div>
                            <div class="ms-auto"> 
                            <nav aria-label="Page navigation" class="pagination-style-
                            <1 mb-0">
                                    <ul class="pagination mb-0">
                                        <li class="page-item disabled">
                                            <a class="page-link" href="javascript:void(0);" tabindex="-1">Previous</a>
                                        </li>
                                        <li class="page-item active"><a class="page-link" href="javascript:void(0);">1</a></li>
                                        <li class="page-item"><a class="page-link" href="javascript:void(0);">2</a></li>
                                        <li class="page-item"><a class="page-link" href="javascript:void(0);">3</a></li>
                                        <li class="page-item">
                                            <a class="page-link" href="javascript:void(0);">Next</a>
                                        </li>
                                    </ul>
                                </nav>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- End::Row-3 -->

@endsection