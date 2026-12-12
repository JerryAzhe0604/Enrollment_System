@extends('layouts.app')

@section('content')

<div class="page-header">

    <div>
        <h1>Class Schedule Management</h1>
        <p>Manage class schedules, classrooms, dates and times.</p>
    </div>

    <div>

        {{-- Admin --}}
        @if(auth()->user()->role === 'admin')

        <a href="{{ route('class-schedules.create') }}"
           class="btn btn-primary">
            Create Schedule
        </a>

        @endif


        {{-- Lecturer --}}
        @if(auth()->user()->role === 'lecturer')

        <a href="{{ route('class-schedules.timetable') }}"
           class="btn btn-primary">
            My Timetable
        </a>

        @endif

    </div>

</div>


@if (session('success'))

<div class="alert alert-success">
    {{ session('success') }}
</div>

@endif


@if (session('error'))

<div class="alert alert-danger">
    {{ session('error') }}
</div>

@endif

{{-- Admin Only: Search Schedule by Lecturer --}}
@if(auth()->user()->isAdmin())

<div class="card" style="margin-bottom: 20px;">

    <form action="{{ route('class-schedules.index') }}"
          method="GET"
          style="display: flex; gap: 10px; align-items: center;">

        {{-- Search Lecturer Name --}}
        <input type="text"
               name="lecturer"
               class="filter-input"
               placeholder="Search lecturer name..."
               value="{{ request('lecturer') }}">

        {{-- Search Button --}}
        <button type="submit"
                class="btn btn-primary">
            Search
        </button>

        {{-- Reset Button --}}
        <a href="{{ route('class-schedules.index') }}"
           class="btn btn-reset">
            Reset
        </a>

    </form>

</div>

@endif


<div class="table-container">

    <table>

        <thead>

            <tr>

                <th>No.</th>

                <th>Course Code</th>

                <th>Course Name</th>

                <th>Section</th>

                <th>Group</th>

                <th>Lecturer</th>

                <th>Start Date</th>

                <th>Day</th>

                <th>End Date</th>

                <th>Time</th>

                <th>Classroom</th>

                <th>Status</th>

                <th>Actions</th>

            </tr>

        </thead>


        <tbody>

            @forelse ($schedules as $schedule)

            @php

            /*
            |--------------------------------------------------------------------------
            | Get class section
            |--------------------------------------------------------------------------
            */

            $section =
            $schedule->classInfo->section;


            /*
            |--------------------------------------------------------------------------
            | Determine class duration
            |--------------------------------------------------------------------------
            */

            $duration = match ($section) {

            'Lecture' => 2,

            'Practical' => 2,

            'Tutorial' => 1,

            default => 0,

            };


            /*
            |--------------------------------------------------------------------------
            | Calculate start and end time
            |--------------------------------------------------------------------------
            */

            $startTime =
            \Carbon\Carbon::parse(
            $schedule->start_time
            );


            $endTime =
            $startTime
            ->copy()
            ->addHours($duration);


            /*
            |--------------------------------------------------------------------------
            | Calculate 13-week schedule dates
            |--------------------------------------------------------------------------
            |
            | Week 1  = Start Date
            | Week 13 = Start Date + 12 weeks
            |
            */

            $scheduleStartDate =
            \Carbon\Carbon::parse(
            $schedule->start_date
            );


            $scheduleEndDate =
            $scheduleStartDate
            ->copy()
            ->addWeeks(12);

            @endphp


            <tr>

                {{-- No. --}}
                <td>
                    {{ $loop->iteration }}
                </td>


                {{-- Course Code --}}
                <td>
                    {{ $schedule->classInfo->course->course_code }}
                </td>


                {{-- Course Name --}}
                <td>
                    {{ $schedule->classInfo->course->course_name }}
                </td>


                {{-- Section --}}
                <td>
                    {{ $schedule->classInfo->section }}
                </td>


                {{-- Group --}}
                <td>
                    {{ $schedule->classInfo->class_group }}
                </td>


                {{-- Lecturer --}}
                <td>

                    @if ($schedule->classInfo->lecturer)

                    <strong>
                        {{ $schedule->classInfo->lecturer->name }}
                    </strong>

                    <br>

                    <small>
                        {{ $schedule->classInfo->lecturer->university_id }}
                    </small>

                    @else

                    -

                    @endif

                </td>


                {{-- Start Date --}}
                <td>

                    {{ $scheduleStartDate->format('d/m/Y') }}

                </td>


                {{-- Day --}}
                <td>

                    {{ $schedule->day }}

                </td>


                {{-- Week 13 End Date --}}
                <td>

                    {{ $scheduleEndDate->format('d/m/Y') }}

                </td>


                {{-- Start Time - End Time --}}
                <td>

                    {{ $startTime->format('g:i A') }}

                    -

                    {{ $endTime->format('g:i A') }}

                </td>


                {{-- Classroom --}}
                <td>

                    {{ $schedule->classroom }}

                </td>


                {{-- Status --}}
                <td>

                    {{ $schedule->status }}

                </td>


                {{-- Actions --}}
                <td>

                    @if(auth()->user()->isAdmin())

                    <a href="{{ route('class-schedules.edit', $schedule->schedule_id) }}"
                       class="btn btn-edit">

                        Edit

                    </a>


                    <form action="{{ route('class-schedules.delete', $schedule->schedule_id) }}"
                          method="POST"
                          style="display: inline;">

                        @csrf
                        @method('DELETE')


                        <button type="submit"
                                class="btn btn-delete"
                                onclick="return confirm('Are you sure you want to delete this schedule?')">

                            Delete

                        </button>

                    </form>

                    @else

                    View Only

                    @endif

                </td>

            </tr>


            @empty


            <tr>

                <td colspan="13"
                    style="text-align: center;">

                    No class schedules found.

                </td>

            </tr>


            @endforelse

        </tbody>

    </table>

    {{-- Pagination --}}
    @if ($schedules->hasPages())

    <div class="pagination-container">

        {{-- Previous --}}
        @if ($schedules->onFirstPage())

        <span class="pagination-disabled">
            Previous
        </span>

        @else

        <a href="{{ $schedules->previousPageUrl() }}"
           class="pagination-button">
            Previous
        </a>

        @endif


        {{-- Page Numbers --}}
        @for ($page = 1; $page <= $schedules->lastPage(); $page++)

        @if ($page == $schedules->currentPage())

        <span class="pagination-active">
            {{ $page }}
        </span>

        @else

        <a href="{{ $schedules->url($page) }}"
           class="pagination-button">
            {{ $page }}
        </a>

        @endif

        @endfor


        {{-- Next --}}
        @if ($schedules->hasMorePages())

        <a href="{{ $schedules->nextPageUrl() }}"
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