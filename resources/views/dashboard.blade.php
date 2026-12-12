@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')

<h1 class="page-title">
    Dashboard
</h1>

<p class="page-description">
    Welcome to the University Enrollment Management System.
</p>


<div class="card">

    <h2 style="margin-bottom: 10px;">
        Welcome, {{ auth()->user()->name }}
    </h2>

    <p>
        Role:
        <strong>{{ ucfirst(auth()->user()->role) }}</strong>
    </p>

</div>


<div style="
     display: grid;
     grid-template-columns: repeat(2, 1fr);
     gap: 20px;
     margin-top: 25px;
     ">

    {{-- ADMIN --}}
    @if(auth()->user()->role === 'admin')

    <div class="card">
        <h2>Course Management</h2>

        <p style="margin: 10px 0 20px;">
            View and manage university courses.
        </p>

        <a href="{{ route('courses.index') }}"
           class="btn btn-primary">
            Open Courses
        </a>
    </div>


    <div class="card">
        <h2>Class Management</h2>

        <p style="margin: 10px 0 20px;">
            View and manage class groups.
        </p>

        <a href="{{ route('classes.index') }}"
           class="btn btn-primary">
            Open Classes
        </a>
    </div>


    <div class="card">
        <h2>Class Schedule Management</h2>

        <p style="margin: 10px 0 20px;">
            View and manage class schedules.
        </p>

        <a href="{{ route('class-schedules.index') }}"
           class="btn btn-primary">
            Open Schedules
        </a>
    </div>


    <div class="card">
        <h2>User Management</h2>

        <p style="margin: 10px 0 20px;">
            View and manage system users.
        </p>

        <a href="{{ route('users.index') }}"
           class="btn btn-primary">
            Open Users
        </a>
    </div>

    <div class="card">
        <h2>Audit Logs</h2>

        <p style="margin: 10px 0 20px;">
            View recorded Class Management activities.
        </p>

        <a href="{{ route('audit-logs.index') }}"
           class="btn btn-primary">
            View Audit Logs
        </a>
    </div>


    {{-- LECTURER --}}
    @elseif(auth()->user()->role === 'lecturer')

    <div class="card">
        <h2>Courses</h2>

        <p style="margin: 10px 0 20px;">
            View university course information.
        </p>

        <a href="{{ route('courses.index') }}"
           class="btn btn-primary">
            View Courses
        </a>
    </div>


    <div class="card">
        <h2>Classes</h2>

        <p style="margin: 10px 0 20px;">
            View class information and assignments.
        </p>

        <a href="{{ route('classes.index') }}"
           class="btn btn-primary">
            View Classes
        </a>
    </div>


    <div class="card">
        <h2>Class Schedule</h2>

        <p style="margin: 10px 0 20px;">
            View class schedules.
        </p>

        <a href="{{ route('class-schedules.index') }}"
           class="btn btn-primary">
            View Schedule
        </a>
    </div>


    {{-- STUDENT --}}
    @elseif(auth()->user()->role === 'student')

    <div class="card">
        <h2>Courses</h2>

        <p style="margin: 10px 0 20px;">
            View available course information.
        </p>

        <a href="{{ route('courses.index') }}"
           class="btn btn-primary">
            View Courses
        </a>
    </div>


    <div class="card">
        <h2>Classes</h2>

        <p style="margin: 10px 0 20px;">
            View class information.
        </p>

        <a href="{{ route('classes.index') }}"
           class="btn btn-primary">
            View Classes
        </a>
    </div>


    <div class="card">
        <h2>Class Schedule</h2>

        <p style="margin: 10px 0 20px;">
            View class schedules.
        </p>

        <a href="{{ route('class-schedules.index') }}"
           class="btn btn-primary">
            View Schedule
        </a>
    </div>

    @endif


    {{-- ALL LOGGED-IN USERS --}}

    <div class="card">

        <h2>My Account</h2>

        <p style="margin: 10px 0 20px;">
            View and update your account information.
        </p>

        <a href="{{ route('account.home') }}"
           class="btn btn-primary">
            My Account
        </a>

    </div>

    {{-- ========================================= --}}
    {{-- ENROLLMENT - Coming Soon --}}
    {{-- ========================================= --}}

    <div class="card">

        <h2>Enrollment</h2>

        <p style="margin: 10px 0 20px;">
            Enrollment management module.
        </p>

        <button class="btn btn-secondary"
                type="button"
                disabled>
            Coming Soon
        </button>

    </div>

</div>

@endsection