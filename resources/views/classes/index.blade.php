@extends('layouts.app')

@section('title', 'Class Management')

@section('content')

<!-- Page Header -->
<h1 class="page-title">Class Management</h1>

<p class="page-description">
    @if(auth()->user()->isAdmin())
    Manage university classes, sections, capacity and lecturers.
    @else
    View university classes, sections, capacity and lecturers.
    @endif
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


<!-- Class Management Card -->
<div class="card">

    <!-- Top Actions -->
    <div class="class-toolbar">


        <!-- ========================================= -->
        <!-- ADMIN ONLY: Create Class -->
        <!-- ========================================= -->

        @if(auth()->user()->isAdmin())

        <a href="{{ route('classes.create') }}"
           class="btn btn-primary">
            + Create New Class
        </a>

        @endif


        <!-- Search and Filter -->
        <form action="{{ route('classes.index') }}"
              method="GET"
              class="filter-form">


            <!-- Search by Course Code -->
            <input type="text"
                   name="search"
                   class="filter-input"
                   placeholder="Search course code..."
                   value="{{ request('search') }}">


            <!-- Filter by Section -->
            <select name="section"
                    class="filter-select">

                <option value="">
                    All Sections
                </option>

                <option value="Lecture"
                        {{ request('section') == 'Lecture' ? 'selected' : '' }}>
                    Lecture
                </option>

                <option value="Practical"
                        {{ request('section') == 'Practical' ? 'selected' : '' }}>
                    Practical
                </option>

                <option value="Tutorial"
                        {{ request('section') == 'Tutorial' ? 'selected' : '' }}>
                    Tutorial
                </option>

            </select>


            <!-- Search Button -->
            <button type="submit"
                    class="btn btn-primary">
                Search
            </button>


            <!-- Reset Button -->
            <a href="{{ route('classes.index') }}"
               class="btn btn-reset">
                Reset
            </a>

        </form>

    </div>


    <!-- Classes Table -->
    <table>

        <thead>

            <tr>

                <th>No.</th>

                <th>Course Code</th>

                <th>Course Name</th>

                <th>Section</th>

                <th>Group</th>

                <th>Duration</th>

                <th>Capacity</th>

                <th>Lecturer</th>

                <th>Status</th>


                <!-- ================================= -->
                <!-- ADMIN ONLY: Actions Column -->
                <!-- ================================= -->

                @if(auth()->user()->isAdmin())

                <th>Actions</th>

                @endif

            </tr>

        </thead>


        <tbody>

            @forelse ($classes as $class)

            <tr>


                <!-- Number -->
                <td>
                    {{ $loop->iteration }}
                </td>


                <!-- Course Code -->
                <td>
                    {{ $class->course->course_code }}
                </td>


                <!-- Course Name -->
                <td>
                    {{ $class->course->course_name }}
                </td>


                <!-- Section -->
                <td>
                    {{ $class->section }}
                </td>


                <!-- Class Group -->
                <td>
                    {{ $class->class_group }}
                </td>


                <!-- Duration -->
                <td>

                    {{ $class->duration }}

                    {{ $class->duration == 1 ? 'Hour' : 'Hours' }}

                </td>


                <!-- Capacity -->
                <td>
                    {{ $class->capacity }}
                </td>


                <!-- Lecturer -->
                <td class="lecturer-cell">

                    @if ($class->lecturer)

                    <div class="lecturer-info">

                        <span class="lecturer-name">
                            {{ $class->lecturer->name }}
                        </span>

                        <span class="lecturer-id">
                            {{ $class->lecturer->university_id }}
                        </span>

                    </div>

                    @else

                    <span class="text-muted">
                        Not assigned
                    </span>

                    @endif

                </td>


                <!-- Status -->
                <td>

                    @if ($class->status == 'Active')

                    <span class="status-active">
                        Active
                    </span>

                    @else

                    <span class="status-cancelled">
                        {{ $class->status }}
                    </span>

                    @endif

                </td>


                <!-- ================================= -->
                <!-- ADMIN ONLY: Edit / Delete -->
                <!-- ================================= -->

                @if(auth()->user()->isAdmin())

                <td>

                    <div class="table-actions">


                        <!-- Edit -->
                        <a href="{{ route('classes.edit', $class->class_id) }}"
                           class="btn btn-edit">

                            Edit

                        </a>


                        <!-- Delete -->
                        <form action="{{ route('classes.delete', $class->class_id) }}"
                              method="POST">

                            @csrf

                            @method('DELETE')


                            <button type="submit"
                                    class="btn btn-delete"
                                    onclick="return confirm('Are you sure you want to delete this class?')">

                                Delete

                            </button>

                        </form>


                    </div>

                </td>

                @endif

            </tr>


            @empty

            <!-- No Classes Found -->
            <tr>

                <td colspan="{{ auth()->user()->isAdmin() ? 10 : 9 }}"
                    style="
                    text-align: center;
                    padding: 30px;
                    color: #777;
                    ">

                    No classes found.

                </td>

            </tr>

            @endforelse

        </tbody>

    </table>

    @if ($classes->hasPages())

    <div class="pagination-container">

        {{-- Previous --}}
        @if ($classes->onFirstPage())
        <span class="pagination-disabled">
            Previous
        </span>
        @else
        <a href="{{ $classes->previousPageUrl() }}"
           class="pagination-button">
            Previous
        </a>
        @endif


        {{-- Page Numbers --}}
        @for ($page = 1; $page <= $classes->lastPage(); $page++)

        @if ($page == $classes->currentPage())

        <span class="pagination-active">
            {{ $page }}
        </span>

        @else

        <a href="{{ $classes->url($page) }}"
           class="pagination-button">
            {{ $page }}
        </a>

        @endif

        @endfor


        {{-- Next --}}
        @if ($classes->hasMorePages())

        <a href="{{ $classes->nextPageUrl() }}"
           class="pagination-button">
            Next
        </a>

        @else

        <span class="pagination-disabled">
            Next
        </span>

        @endif

    </div>

    @endif

</div>

@endsection