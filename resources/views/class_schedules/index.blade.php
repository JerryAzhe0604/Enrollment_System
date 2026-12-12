@extends('layouts.app')

@section('content')

<div class="page-header">

    <div>
        <h1>Class Schedule Management</h1>
        <p>Manage class schedules, classrooms, dates and times.</p>
    </div>

    <div>


        @if(auth()->user()->role === 'admin')

        <a href="{{ route('class-schedules.create') }}"
           class="btn btn-primary">
            Create Schedule
        </a>

        @endif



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


@if(auth()->user()->isAdmin())

<div class="card" style="margin-bottom: 20px;">

    <form action="{{ route('class-schedules.index') }}"
          method="GET"
          style="display: flex; gap: 10px; align-items: center;">


        <input type="text"
               name="lecturer"
               class="filter-input"
               placeholder="Search lecturer name..."
               value="{{ request('lecturer') }}">


        <button type="submit"
                class="btn btn-primary">
            Search
        </button>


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







            $section =
            $schedule->classInfo->section;








            $duration = match ($section) {

            'Lecture' => 2,

            'Practical' => 2,

            'Tutorial' => 1,

            default => 0,

            };








            $startTime =
            \Carbon\Carbon::parse(
            $schedule->start_time
            );


            $endTime =
            $startTime
            ->copy()
            ->addHours($duration);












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


                <td>
                    {{ $loop->iteration }}
                </td>



                <td>
                    {{ $schedule->classInfo->course->course_code }}
                </td>



                <td>
                    {{ $schedule->classInfo->course->course_name }}
                </td>



                <td>
                    {{ $schedule->classInfo->section }}
                </td>



                <td>
                    {{ $schedule->classInfo->class_group }}
                </td>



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



                <td>

                    {{ $scheduleStartDate->format('d/m/Y') }}

                </td>



                <td>

                    {{ $schedule->day }}

                </td>



                <td>

                    {{ $scheduleEndDate->format('d/m/Y') }}

                </td>



                <td>

                    {{ $startTime->format('g:i A') }}

                    -

                    {{ $endTime->format('g:i A') }}

                </td>



                <td>

                    {{ $schedule->classroom }}

                </td>



                <td>

                    {{ $schedule->status }}

                </td>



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


    @if ($schedules->hasPages())

    <div class="pagination-container">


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