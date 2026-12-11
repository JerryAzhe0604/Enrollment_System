@extends('enrollment.layout')

@section('title', 'Class Timetable')

@section('content')
@php
$days = [
'Monday', 'Tuesday', 'Wednesday',
'Thursday', 'Friday', 'Saturday', 'Sunday',
];

// Default display: 8 AM to 7 PM.
$startHour = 8;
$endHour = 19;

// Expand the display if a class starts earlier or finishes later.
foreach ($timeslots as $slot) {
$start = \Carbon\Carbon::parse($slot['start_time']);
$end = \Carbon\Carbon::parse($slot['end_time']);

$startHour = min($startHour, $start->hour);
$endHour = max(
$endHour,
$end->hour + ($end->minute > 0 ? 1 : 0)
);
}

$totalMinutes = ($endHour - $startHour) * 60;
$totalHours = $endHour - $startHour;
@endphp

<style>
    .timetable-scroll {
        overflow-x: auto;
    }

    .timetable {
        min-width: 1100px;
        border: 1px solid #d5dce5;
    }

    .timetable-row {
        display: grid;
        grid-template-columns: 110px minmax(0, 1fr);
        border-bottom: 1px solid #d5dce5;
    }

    .day-label {
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 12px;
        background: #e6ecf3;
        font-weight: bold;
        border-right: 1px solid #d5dce5;
    }

    .hour-labels {
        display: grid;
        background: #f5f7fa;
    }

    .hour-label {
        padding: 12px 4px;
        text-align: center;
        border-right: 1px solid #d5dce5;
        font-size: 13px;
    }

    .day-slots {
        display: grid;
        grid-auto-flow: row dense;
        gap: 6px 0;
        min-height: 90px;
        padding: 6px 0;
        background-image: linear-gradient(
            to right,
            #d5dce5 1px,
            transparent 1px
            );
    }

    .class-block {
        margin: 0 3px;
        padding: 10px 6px;
        border-radius: 5px;
        color: white;
        text-align: center;
        overflow-wrap: anywhere;
        font-size: 13px;
    }

    .class-block p {
        margin: 6px 0;
    }

    .available {
        background: #357a45;
    }

    .full {
        background: #64748b;
    }

    .legend {
        display: flex;
        gap: 20px;
        margin: 15px 0;
    }

    .legend span {
        padding: 7px 12px;
        border-radius: 4px;
        color: white;
    }
</style>

<div class="card">
    <h1>{{ $course->course_code }} — {{ $course->course_name }}</h1>

    <p>{{ $course->credit_hour }} credit hours</p>

    <a href="{{ route('enrollment.course', $course->course_id) }}">
        Back to Course
    </a>

    <div style="margin-top: 20px;">
        @foreach ($required_sections as $classType)
        <a
            class="btn"
            style="margin: 0 8px 8px 0;"
            href="{{ route('enrollment.timeslots', [
                        'courseId' => $course->course_id,
                        'section' => $classType,
                    ]) }}"
            @if ($section === $classType)
            aria-current="page"
            @endif
            >
            {{ $classType }}
        </a>
        @endforeach
    </div>
</div>

<div class="card">
    <h2>{{ $section }} — Weekly Timeslots</h2>

    <p>Each block represents a class group option.</p>

    <div class="legend">
        <span class="available">Available</span>
        <span class="full">Full</span>
    </div>

    @if (empty($timeslots))
    <div class="warning">
        No schedules are available for this class type.
    </div>
    @endif

    <div class="timetable-scroll">
        <div class="timetable">

            {{-- Time headings --}}
            <div class="timetable-row">
                <div class="day-label">Day / Time</div>

                <div
                    class="hour-labels"
                    style="grid-template-columns: repeat({{ $totalHours }}, 1fr);"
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

            {{-- One timetable row for each day --}}
            @foreach ($days as $day)
            <div class="timetable-row">
                <div class="day-label">{{ $day }}</div>

                <div
                    class="day-slots"
                    style="
                    grid-template-columns:
                    repeat({{ $totalMinutes }}, minmax(0, 1fr));
                    background-size:
                    {{ 100 / $totalHours }}% 100%;
                    "
                    >
                    @foreach ($timeslots as $slot)
                    @continue($slot['day'] !== $day)

                    @php
                    $start = \Carbon\Carbon::parse(
                    $slot['start_time']
                    );

                    $end = \Carbon\Carbon::parse(
                    $slot['end_time']
                    );

                    // Each grid column represents one minute.
                    $startColumn =
                    (($start->hour - $startHour) * 60)
                    + $start->minute + 1;

                    $duration =
                    ($end->hour * 60 + $end->minute)
                    - ($start->hour * 60 + $start->minute);

                    $status = $slot['available_seats'] > 0
                    ? 'available'
                    : 'full';
                    @endphp

                    <article
                        class="class-block {{ $status }}"
                        style="
                        grid-column:
                        {{ $startColumn }} / span {{ $duration }};
                        "
                        >
                        <strong>
                            {{ $course->course_code }}
                            — {{ $slot['class_group'] }}
                        </strong>

                        <p>{{ $slot['lecturer_name'] }}</p>

                        <p>{{ $slot['classroom'] }}</p>

                        <p>
                            {{ $slot['start_time'] }}
                            –
                            {{ $slot['end_time'] }}
                        </p>

                        <p>
                            Seats:
                            {{ $slot['available_seats'] }}
                            / {{ $slot['capacity'] }}
                        </p>

                        <small>
                            {{ $slot['start_date'] }}
                            –
                            {{ $slot['end_date'] }}
                        </small>
                    </article>
                    @endforeach
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>
@endsection