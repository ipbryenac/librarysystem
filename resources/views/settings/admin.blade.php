@extends('admin.layouts.master')

@section('title')
Library | Settings
@endsection

@section('contents')
<div class="page-wrap">
    <div class="page-head">
        <div>
            <div class="page-crumb">
                <a href="{{ route('dashboard') }}">Dashboard</a>
                <span aria-hidden="true">/</span>
                <span>Settings</span>
            </div>
            <h1 class="page-title">Settings</h1>
            <p class="page-sub">Adjust the light, paper and type of the library around you.</p>
        </div>
    </div>

    @include('settings._form')
</div>
@endsection
