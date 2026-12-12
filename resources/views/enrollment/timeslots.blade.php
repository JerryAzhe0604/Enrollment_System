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

    .reserved {
        background: #2563a6;
    }

    .conflict {
        background: #b42332;
    }

    .class-block form {
        margin-top: 10px;
    }

    .slot-action {
        width: 100%;
        padding: 8px;
        background: white;
        color: #1e3a5f;
        border: 0;
        border-radius: 4px;
        cursor: pointer;
        font: inherit;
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

    @if (session('success'))
    <p role="status">{{ session('success') }}</p>
    @endif

    @if ($plan_confirmed)
    <div class="warning">
        Your plan is confirmed. Selections are locked.
    </div>
    @endif

    @if ($reservation_seconds !== null)
    <div class="warning" role="status">
        Reservation time remaining:
        <strong id="reservation-clock"></strong>
    </div>
    @endif

    <p>Each block represents a class group option.</p>

    <div class="legend">
        <span class="available">Available</span>
        <span class="reserved">Reserved by You</span>
        <span class="conflict">Time Clash</span>
        <span class="full">Full</span>
    </div>

    @if (empty($timeslots))
    <div class="warning">
        No schedules are available for this class type.
    </div>
    @endif

    @if (collect($timeslots)->contains('status', 'conflict'))
    <div class="warning">
        <h3>Conflicting Reservations</h3>

        @foreach ($timeslots as $slot)
        @if ($slot['status'] === 'conflict')
        <p>
            <strong>
                {{ $course->course_code }}
                — {{ $section }}
                {{ $slot['class_group'] }}
            </strong>
            conflicts with:
        </p>

        <ul>
            @foreach ($slot['conflicts'] as $conflict)
            <li>
                <strong>
                    {{ $conflict['course_code'] }}
                    — {{ $conflict['course_name'] }}
                </strong>

                <br>

                {{ $conflict['section'] }}
                {{ $conflict['class_group'] }}

                <br>

                {{ $conflict['day'] }},
                {{ $conflict['start_time'] }}
                –
                {{ $conflict['end_time'] }}

                <br>

                <a
                    href="{{ route('enrollment.timeslots', [
                                    'courseId' => $conflict['course_id'],
                                    'section' => $conflict['section'],
                                ]) }}"
                    target="_blank"
                    rel="noopener"
                    >
                    View / Change Reservation
                </a>
            </li>
            @endforeach
        </ul>
        @endif
        @endforeach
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

                    $status = $slot['status'];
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
                            Seats taken:
                            {{ $slot['occupied_seats'] }}
                            / {{ $slot['capacity'] }}
                        </p>

                        <small>
                            {{ $slot['start_date'] }}
                            –
                            {{ $slot['end_date'] }}
                        </small>
                        <p><strong>{{ ucfirst($slot['status']) }}</strong></p>

                        @if ($slot['can_select'])
                        <form
                            method="POST"
                            action="{{ route('enrollment.reserve', $slot['class_id']) }}"
                            >
                            @csrf
                            <button type="submit" class="slot-action">
                                Select
                            </button>
                        </form>
                        @elseif ($slot['can_remove'])
                        <form
                            method="POST"
                            action="{{ route('enrollment.remove', $slot['class_id']) }}"
                            >
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="slot-action">
                                Remove
                            </button>
                        </form>
                        @endif
                    </article>
                    @endforeach
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>
@if ($reservation_seconds !== null)
<script>
    const reservationDeadline =
            performance.now() + @json($reservation_seconds) * 1000;
            function updateReservationClock() {
                const remaining = Math.max(
                        0,
                        Math.ceil(
                                (reservationDeadline - performance.now()) / 1000
                                )
                        );

                if (remaining === 0) {
                    window.location.reload();
                    return;
                }

                const minutes = Math.floor(remaining / 60);
                const seconds = remaining % 60;

                document.getElementById('reservation-clock').textContent =
                        String(minutes).padStart(2, '0')
                        + ':'
                        + String(seconds).padStart(2, '0');
            }

    updateReservationClock();
    setInterval(updateReservationClock, 1000);
</script>
@endif
@endsection