@extends('layouts.app')

@section('title', 'Course Management')

@section('content')

<h1 class="page-title">Course Management</h1>

<p class="page-description">
    Manage university courses, course types and credit hours.
</p>


<!-- Success Message -->
@if (session('success'))

    <div class="alert-success">
        {{ session('success') }}
    </div>

@endif


<!-- Error Message -->
@if (session('error'))

    <div class="alert-error">
        {{ session('error') }}
    </div>

@endif


<div class="card">

    <!-- Top Actions -->
    <div class="class-toolbar">

        <!-- Create Course -->
        <a href="{{ route('courses.create') }}"
           class="btn btn-primary">
            + Create New Course
        </a>


        <!-- Search and Filter -->
        <form action="{{ route('courses.index') }}"
              method="GET"
              class="filter-form">

            <input type="text"
                   name="search"
                   class="filter-input"
                   placeholder="Search course code or name..."
                   value="{{ request('search') }}">


            <!-- Course Type Filter -->
            <select name="course_type"
                    class="filter-select">

                <option value="">
                    All Types
                </option>

                <option value="Main Course"
                    {{ request('course_type') == 'Main Course' ? 'selected' : '' }}>
                    Main Course
                </option>

                <option value="Elective"
                    {{ request('course_type') == 'Elective' ? 'selected' : '' }}>
                    Elective
                </option>

            </select>


            <button type="submit"
                    class="btn btn-primary">
                Search
            </button>


            <a href="{{ route('courses.index') }}"
               class="btn btn-reset">
                Reset
            </a>

        </form>

    </div>


    <!-- Course Table -->
    <table>

        <thead>

            <tr>
                <th>No.</th>
                <th>Course Code</th>
                <th>Course Name</th>
                <th>Course Type</th>
                <th>Credit Hour</th>
                <th>Actions</th>
            </tr>

        </thead>


        <tbody>

            @forelse ($courses as $course)

                <tr>

                    <!-- Number -->
                    <td>
                        {{ $loop->iteration }}
                    </td>


                    <!-- Course Code -->
                    <td>
                        {{ $course->course_code }}
                    </td>


                    <!-- Course Name -->
                    <td>
                        {{ $course->course_name }}
                    </td>


                    <!-- Course Type -->
                    <td>
                        {{ $course->course_type }}
                    </td>


                    <!-- Credit Hour -->
                    <td>
                        {{ $course->credit_hour }}
                    </td>


                    <!-- Actions -->
                    <td>

                        <!-- Edit -->
                        <a href="{{ route('courses.edit', $course->course_id) }}"
                           class="btn btn-edit">
                            Edit
                        </a>


                        <!-- Delete -->
                        <form action="{{ route('courses.delete', $course->course_id) }}"
                              method="POST"
                              style="display: inline;">

                            @csrf
                            @method('DELETE')

                            <button type="submit"
                                    class="btn btn-delete"
                                    onclick="return confirm('Are you sure you want to delete this course?')">
                                Delete
                            </button>

                        </form>

                    </td>

                </tr>

            @empty

                <tr>

                    <td colspan="6"
                        style="text-align: center;
                               padding: 30px;
                               color: #777;">

                        No courses found.

                    </td>

                </tr>

            @endforelse

        </tbody>

    </table>

</div>

@endsection