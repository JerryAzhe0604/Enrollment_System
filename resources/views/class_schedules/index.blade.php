@extends('layouts.app')

@section('content')

<div class="page-header">
    <div>
        <h1>Class Schedule Management</h1>
        <p>Manage class schedules, times and classrooms.</p>
    </div>

    @if(auth()->user()->isAdmin())
    <a href="{{ route('class-schedules.create') }}"
       class="btn btn-primary">
        + Create Schedule
    </a>
    @endif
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
                <th>Day</th>
                <th>Time</th>
                <th>Classroom</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>


        <tbody>

            @forelse ($schedules as $schedule)

            @php

            // Get the class section
            $section = $schedule->classInfo->section;

            /*
            |--------------------------------------------------------------------------
            | Determine duration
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
            | Calculate Start Time
            |--------------------------------------------------------------------------
            */

            $startTime = \Carbon\Carbon::parse(
            $schedule->start_time
            );


            /*
            |--------------------------------------------------------------------------
            | Calculate End Time
            |--------------------------------------------------------------------------
            */

            $endTime = $startTime
            ->copy()
            ->addHours($duration);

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
                    {{ $schedule->day }}
                </td>


                {{-- Start Time - End Time --}}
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
                <td colspan="11"
                    style="text-align: center;">

                    No class schedules found.

                </td>
            </tr>

            @endforelse

        </tbody>

    </table>

</div>

@endsection