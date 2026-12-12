@extends('layouts.app')

@section('title', 'Course Management')

@section('content')

<h1 class="page-title">Course Management</h1>

<p class="page-description">

    @if(auth()->user()->isAdmin())

    Manage university courses, course types, credit hours,
    years and semesters.

    @else

    View university courses, course types, credit hours,
    years and semesters.

    @endif

</p>



@if (session('success'))

<div class="alert-success">
    {{ session('success') }}
</div>

@endif



@if (session('error'))

<div class="alert-error">
    {{ session('error') }}
</div>

@endif


<div class="card">



    <div class="class-toolbar">






        @if(auth()->user()->isAdmin())

        <a href="{{ route('courses.create') }}"
           class="btn btn-primary">

            + Create New Course

        </a>

        @endif






        <form action="{{ route('courses.index') }}"
              method="GET"
              class="filter-form">



            <input type="text"
                   name="search"
                   class="filter-input"
                   placeholder="Search course code or name..."
                   value="{{ request('search') }}">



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



            <select name="year"
                    class="filter-select">

                <option value="">
                    All Years
                </option>

                <option value="Y1"
                        {{ request('year') == 'Y1' ? 'selected' : '' }}>

                    Year 1

                </option>

                <option value="Y2"
                        {{ request('year') == 'Y2' ? 'selected' : '' }}>

                    Year 2

                </option>

                <option value="Y3"
                        {{ request('year') == 'Y3' ? 'selected' : '' }}>

                    Year 3

                </option>

            </select>



            <select name="semester"
                    class="filter-select">

                <option value="">
                    All Semesters
                </option>

                <option value="S1"
                        {{ request('semester') == 'S1' ? 'selected' : '' }}>

                    Semester 1

                </option>

                <option value="S2"
                        {{ request('semester') == 'S2' ? 'selected' : '' }}>

                    Semester 2

                </option>

                <option value="S3"
                        {{ request('semester') == 'S3' ? 'selected' : '' }}>

                    Semester 3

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






    <table>

        <thead>

            <tr>

                <th>No.</th>

                <th>Course Code</th>

                <th>Course Name</th>

                <th>Course Type</th>

                <th>Credit Hour</th>

                <th>Year</th>

                <th>Semester</th>



                @if(auth()->user()->isAdmin())

                <th>Actions</th>

                @endif

            </tr>

        </thead>


        <tbody>

            @forelse ($courses as $course)

            <tr>



                <td>
                    {{ $loop->iteration }}
                </td>



                <td>
                    {{ $course->course_code }}
                </td>



                <td>
                    {{ $course->course_name }}
                </td>



                <td>
                    {{ $course->course_type }}
                </td>



                <td>
                    {{ $course->credit_hour }}
                </td>



                <td>
                    {{ $course->year }}
                </td>



                <td>
                    {{ $course->semester }}
                </td>






                @if(auth()->user()->isAdmin())

                <td>


                    <a href="{{ route('courses.edit', $course->course_id) }}"
                       class="btn btn-edit">

                        Edit

                    </a>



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

                @endif

            </tr>


            @empty

            <tr>

                <td colspan="{{ auth()->user()->isAdmin() ? 8 : 7 }}"
                    style="
                    text-align: center;
                    padding: 30px;
                    color: #777;
                    ">

                    No courses found.

                </td>

            </tr>

            @endforelse

        </tbody>

    </table>

</div>

@endsection