@extends('layouts.app')

@section('title', 'My Timetable')

@section('content')

@php

$days = [
'Monday',
'Tuesday',
'Wednesday',
'Thursday',
'Friday',
'Saturday'
];

$startHour = 8;
$endHour = 19;

foreach ($schedules as $schedule) {

$start = \Carbon\Carbon::parse(
$schedule->start_time
);

$end = \Carbon\Carbon::parse(
$schedule->display_end_time
);

$startHour = min(
$startHour,
$start->hour
);

$endHour = max(
$endHour,
$end->hour + ($end->minute > 0 ? 1 : 0)
);
}

$totalMinutes = ($endHour - $startHour) * 60;
$totalHours = $endHour - $startHour;

@endphp


<div class="page-header">

    <div>
        <h1>My Timetable</h1>
        <p>View your weekly teaching schedule.</p>
    </div>

</div>


<div class="card">

    <h2>Weekly Teaching Timetable</h2>

    @if ($schedules->isEmpty())

    <div class="timetable-empty">
        No teaching schedules found.
    </div>

    @else

    <div class="timetable-scroll">

        <div class="timetable">

            {{-- =====================================================
                     TIME HEADER
                     ===================================================== --}}

            <div class="timetable-row">

                <div class="day-label">
                    Day / Time
                </div>

                <div
                    class="hour-labels"
                    style="
                    grid-template-columns:
                    repeat({{ $totalHours }}, 1fr);
                    "
                    >

                    @for ($hour = $startHour; $hour < $endHour; $hour++)

                    <div class="hour-label">

                        {{ sprintf('%02d:00', $hour) }}

                        <br>

                        {{ sprintf('%02d:00', $hour + 1) }}

                    </div>

                    @endfor

                </div>

            </div>


            {{-- =====================================================
                     DAYS
                     ===================================================== --}}

            @foreach ($days as $day)

            <div class="timetable-row">

                <div class="day-label">
                    {{ $day }}
                </div>


                <div
                    class="day-slots"
                    style="
                    grid-template-columns:
                    repeat(
                    {{ $totalMinutes }},
                    minmax(0, 1fr)
                    );

                    background-size:
                    {{ 100 / $totalHours }}% 100%;
                    "
                    >

                    @foreach ($schedules as $schedule)

                    @continue($schedule->day !== $day)

                    @php

                    $start = \Carbon\Carbon::parse(
                    $schedule->start_time
                    );

                    $durationMinutes = $schedule->duration_minutes;

                    $end = \Carbon\Carbon::parse(
                    $schedule->display_end_time
                    );

                    $startColumn =
                    (($start->hour - $startHour) * 60)
                    + $start->minute
                    + 1;

                    @endphp

                    <article
                        class="class-block"
                        style="
                        grid-column:
                        {{ $startColumn }} / span {{ $durationMinutes }};
                        "
                        >

                        <strong>
                            {{ $schedule->classInfo->course->course_code }}
                        </strong>

                        <p>
                            {{ $schedule->classInfo->section }}

                            @if ($schedule->classInfo->class_group)
                            {{ $schedule->classInfo->class_group }}
                            @endif
                        </p>

                        <p>
                            {{ $schedule->classroom }}
                        </p>

                        <small>
                            {{ $start->format('H:i') }}
                            -
                            {{ $end->format('H:i') }}
                        </small>

                    </article>

                    @endforeach

                </div>

            </div>

            @endforeach

        </div>

    </div>

    @endif

</div>

@endsection