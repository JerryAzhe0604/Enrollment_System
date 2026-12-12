@extends('enrollment.layout')

@section('title', 'Review Enrollment')

@section('content')
@php
$days = [
'Monday', 'Tuesday', 'Wednesday',
'Thursday', 'Friday', 'Saturday', 'Sunday',
];

$startHour = 8;
$endHour = 19;

foreach ($slots as $slot) {
$startHour = min(
$startHour,
(int) floor($slot['start_minutes'] / 60)
);

$endHour = max(
$endHour,
(int) ceil($slot['end_minutes'] / 60)
);
}

$totalHours = $endHour - $startHour;
$totalMinutes = $totalHours * 60;

$reviewSeconds = 0;

if (!$plan_confirmed && $expires_at) {
$reviewSeconds = max(
0,
(int) ceil(
now()->diffInSeconds(
\Carbon\Carbon::parse($expires_at),
false
)
)
);
}
@endphp

<style>
    .enrollment-review .card {
        margin-bottom: 20px;
    }

    .enrollment-review .card > h1,
    .enrollment-review .card > h2 {
        margin-bottom: 12px;
    }

    .enrollment-review .card > p {
        margin-bottom: 12px;
    }

    .enrollment-review .warning {
        padding: 15px;
        margin-bottom: 20px;
        background: #fff2cd;
        border-radius: 5px;
    }

    .enrollment-review .warning h2 {
        margin-bottom: 10px;
    }

    .enrollment-review .warning ul {
        margin-left: 20px;
    }

    .enrollment-review .warning li {
        margin-bottom: 12px;
    }

    .enrollment-review .review-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 15px;
        margin-top: 20px;
    }

    .enrollment-review .review-confirm:disabled {
        opacity: .5;
        cursor: not-allowed;
    }
</style>

<div class="enrollment-review">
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
            {{ $plan_confirmed
                ? 'My Confirmed Timetable'
                : 'Review Enrollment' }}
        </h1>

        <p>
            Year {{ $study_year }}, Semester {{ $semester }}
            &middot; {{ $credit_hours }} course credits
            &middot; Required:
            {{ $minimum_credit_hours }}–{{ $maximum_credit_hours }}
        </p>

        @if ($plan_confirmed)
        <p>
            Confirmed on {{ $confirmed_at }}.
            Your selections are locked.
        </p>
        @else
        <p>
            Check every selected class before confirming
            your enrollment.
        </p>
        @endif

        <a href="{{ route('enrollment.index') }}">
            Back to My Enrollment
        </a>

        @if (!$plan_confirmed && $expires_at)
        <p style="margin-top: 12px;">
            Reservation time remaining:
            <strong id="review-clock" role="status">
                Calculating...
            </strong>
        </p>
        @endif
    </div>

    @if (session('success'))
    <div class="alert-success" role="status">
        {{ session('success') }}
    </div>
    @endif

    @if ($issues && !$errors->any())
    <div class="warning" role="alert">
        <h2>
            {{ $plan_confirmed
                    ? 'Timetable notice'
                    : 'Before you can confirm' }}
        </h2>

        <ul>
            @foreach ($issues as $issue)
            <li>{{ $issue }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <div class="card">
        <h2>Weekly Timetable</h2>

        @if (empty($slots))
        <div class="timetable-empty">
            No classes are available to display.
            Return to your enrollment plan.
        </div>
        @else
        <p>
            Each block shows a selected class and its weekly
            meeting time.
        </p>

        <div
            class="timetable-scroll"
            tabindex="0"
            aria-label="Weekly timetable"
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
                        @foreach ($slots as $slot)
                        @continue($slot['day'] !== $day)

                        <article
                            class="class-block"
                            style="
                            grid-column:
                            {{ $slot['start_minutes'] - $startHour * 60 + 1 }}
                            / span
                            {{ $slot['end_minutes'] - $slot['start_minutes'] }};
                            "
                            >
                            <strong>
                                {{ $slot['course_code'] }}
                            </strong>

                            <p>{{ $slot['course_name'] }}</p>

                            <p>
                                {{ $slot['section'] }}
                                {{ $slot['class_group'] }}
                            </p>

                            <p>
                                {{ $slot['start_time'] }}
                                – {{ $slot['end_time'] }}
                            </p>

                            <p>{{ $slot['classroom'] }}</p>

                            <p>{{ $slot['lecturer_name'] }}</p>

                            <small>
                                {{ \Carbon\Carbon::parse(
                                                $slot['start_date']
                                            )->format('d M Y') }}
                                –
                                {{ \Carbon\Carbon::parse(
                                                $slot['end_date']
                                            )->format('d M Y') }}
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

    @unless ($plan_confirmed)
    <div class="card">
        <h2>Confirm Your Enrollment</h2>

        <p>
            After confirmation, you cannot change or remove
            these selections.
        </p>

        @if (!$can_confirm)
        <p>
            Resolve the issues above, then review
            your plan again.
        </p>
        @endif

        <div class="review-actions">
            <a href="{{ route('enrollment.index') }}">
                Change My Selections
            </a>

            <a href="{{ route('enrollment.review') }}">
                Refresh Review
            </a>

            <form
                method="POST"
                action="{{ route('enrollment.confirm') }}"
                >
                @csrf

                <input
                    type="hidden"
                    name="review_token"
                    value="{{ $review_token }}"
                    >

                <button
                    id="confirm-enrollment"
                    class="btn btn-primary review-confirm"
                    type="submit"
                    @disabled(!$can_confirm)
                    >
                    Confirm Enrollment
                </button>
            </form>
        </div>
    </div>
    @endunless
</div>

@if (!$plan_confirmed && $expires_at)
<script>
    (() => {
        const seconds = @json($reviewSeconds);
                const deadline = performance.now() + seconds * 1000;

        const clock = document.getElementById('review-clock');
        const button = document.getElementById('confirm-enrollment');

        function updateClock() {
            const remaining = Math.max(
                    0,
                    Math.ceil((deadline - performance.now()) / 1000)
                    );

            if (remaining === 0) {
                clock.textContent =
                        'Expired. Return to your plan and select again.';

                if (button) {
                    button.disabled = true;
                }

                return;
            }

            clock.textContent =
                    String(Math.floor(remaining / 60)).padStart(2, '0')
                    + ':'
                    + String(remaining % 60).padStart(2, '0');
        }

        updateClock();
        setInterval(updateClock, 1000);
    })();
</script>
@endif
@endsection