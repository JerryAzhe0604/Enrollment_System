@extends('enrollment.layout')

@section('title', 'Class Timetable')

@section('content')
@php
$days = [
'Monday', 'Tuesday', 'Wednesday',
'Thursday', 'Friday', 'Saturday', 'Sunday',
];

$startHour = 8;
$endHour = 19;

foreach ($timeslots as $slot) {
$start = \Carbon\Carbon::parse($slot['start_time']);
$end = \Carbon\Carbon::parse($slot['end_time']);

$startHour = min($startHour, $start->hour);

$endHour = max(
$endHour,
$end->hour + ($end->minute > 0 ? 1 : 0)
);
}

$totalHours = $endHour - $startHour;
$totalMinutes = $totalHours * 60;
@endphp

<style>
    .enrollment-timeslots .card {
        margin-bottom: 20px;
    }

    .enrollment-timeslots .card > h1,
    .enrollment-timeslots .card > h2 {
        margin-bottom: 12px;
    }

    .enrollment-timeslots .card > p {
        margin-bottom: 12px;
    }

    .enrollment-timeslots .warning {
        padding: 15px;
        margin-bottom: 20px;
        background: #fff2cd;
        border-radius: 5px;
    }

    .enrollment-timeslots .warning h3 {
        margin-bottom: 10px;
    }

    .enrollment-timeslots .warning p {
        margin: 10px 0;
    }

    .enrollment-timeslots .warning ul {
        margin-left: 20px;
    }

    .enrollment-timeslots .warning li {
        margin-bottom: 12px;
    }

    .enrollment-timeslots .class-block.available,
    .enrollment-timeslots .legend .available {
        background: #357a45;
    }

    .enrollment-timeslots .class-block.reserved,
    .enrollment-timeslots .legend .reserved {
        background: #2563a6;
    }

    .enrollment-timeslots .class-block.conflict,
    .enrollment-timeslots .legend .conflict {
        background: #b42332;
    }

    .enrollment-timeslots .class-block.full,
    .enrollment-timeslots .legend .full {
        background: #64748b;
    }

    .enrollment-timeslots .legend {
        display: flex;
        flex-wrap: wrap;
        gap: 15px;
        margin: 15px 0;
    }

    .enrollment-timeslots .legend span {
        padding: 7px 12px;
        border-radius: 4px;
        color: white;
    }

    .enrollment-timeslots .class-block form {
        margin-top: 10px;
    }

    .enrollment-timeslots .slot-action {
        width: 100%;
        padding: 8px;
        background: white;
        color: #1e3a5f;
        border: 0;
        border-radius: 4px;
        cursor: pointer;
        font: inherit;
    }

    .enrollment-timeslots .class-type-links {
        margin-top: 20px;
    }

    .enrollment-timeslots .class-type-links .btn {
        margin: 0 8px 8px 0;
    }
</style>

<div class="enrollment-timeslots">
    @if ($errors->any())
    <div class="alert-error" role="alert">
        <ul>
            @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <div class="card">
        <h1>
            {{ $course->course_code }}
            — {{ $course->course_name }}
        </h1>

        <p>{{ $course->credit_hour }} credit hours</p>

        <a href="{{ route('enrollment.course', $course->course_id) }}">
            Back to Course
        </a>

        <div class="class-type-links">
            @foreach ($required_sections as $classType)
            <a
                class="btn btn-primary"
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
        <div class="alert-success" role="status">
            {{ session('success') }}
        </div>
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
                    – {{ $conflict['end_time'] }}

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

        <div
            class="timetable-scroll"
            tabindex="0"
            aria-label="{{ $section }} weekly class options"
            >
            <div class="timetable">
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
                            style="grid-column: {{ $startColumn }} / span {{ $duration }};"
                            >
                            <strong>
                                {{ $course->course_code }}
                                — {{ $slot['class_group'] }}
                            </strong>

                            <p>{{ $slot['lecturer_name'] }}</p>

                            <p>{{ $slot['classroom'] }}</p>

                            <p>
                                {{ $slot['start_time'] }}
                                – {{ $slot['end_time'] }}
                            </p>

                            <p>
                                Seats taken:
                                {{ $slot['occupied_seats'] }}
                                / {{ $slot['capacity'] }}
                            </p>

                            <small>
                                {{ $slot['start_date'] }}
                                – {{ $slot['end_date'] }}
                            </small>

                            <p>
                                <strong>
                                    {{ ucfirst($slot['status']) }}
                                </strong>
                            </p>

                            @if ($slot['can_select'])
                            <form
                                method="POST"
                                action="{{ route('enrollment.reserve', $slot['class_id']) }}"
                                >
                                @csrf

                                <button
                                    type="submit"
                                    class="slot-action"
                                    >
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

                                <button
                                    type="submit"
                                    class="slot-action"
                                    >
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
</div>

@if ($reservation_seconds !== null)
<script>
    (() => {
        const seconds = @json($reservation_seconds);
                const deadline = performance.now() + seconds * 1000;
        const clock = document.getElementById('reservation-clock');

        function updateClock() {
            const remaining = Math.max(
                    0,
                    Math.ceil((deadline - performance.now()) / 1000)
                    );

            if (remaining === 0) {
                window.location.reload();
                return;
            }

            const minutes = Math.floor(remaining / 60);
            const seconds = remaining % 60;

            clock.textContent =
                    String(minutes).padStart(2, '0')
                    + ':'
                    + String(seconds).padStart(2, '0');
        }

        updateClock();
        setInterval(updateClock, 1000);
    })();
</script>
@endif
@endsection