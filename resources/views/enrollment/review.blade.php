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
    @endphp

    <style>
        .review-scroll {
            overflow-x: auto;
        }

        .review-timetable {
            min-width: 1050px;
            border: 1px solid #d5dce5;
        }

        .review-row {
            display: grid;
            grid-template-columns: 110px minmax(0, 1fr);
            border-bottom: 1px solid #d5dce5;
        }

        .review-day {
            display: flex;
            align-items: center;
            justify-content: center;
            background: #e6ecf3;
            border-right: 1px solid #d5dce5;
            font-weight: bold;
            padding: 12px;
        }

        .review-hours {
            display: grid;
            background: #f5f7fa;
        }

        .review-hour {
            text-align: center;
            padding: 12px 4px;
            border-right: 1px solid #d5dce5;
            font-size: 12px;
        }

        .review-slots {
            display: grid;
            grid-auto-flow: row dense;
            gap: 6px 0;
            min-height: 85px;
            padding: 6px 0;
            background-image: linear-gradient(
                to right,
                #d5dce5 1px,
                transparent 1px
            );
        }

        .review-class {
            margin: 0 3px;
            padding: 10px 6px;
            border-radius: 5px;
            background: #2563a6;
            color: white;
            text-align: center;
            overflow-wrap: anywhere;
            font-size: 12px;
        }

        .review-class p {
            margin: 6px 0;
        }

        .review-actions {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-top: 20px;
        }

        .review-confirm:disabled {
            opacity: .5;
            cursor: not-allowed;
        }

        .review-success {
            padding: 15px;
            background: #e5f3e9;
            border-radius: 5px;
        }
    </style>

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
            <p>
                Reservation time remaining:
                <strong id="review-clock" role="status">
                    Calculating...
                </strong>
            </p>
        @endif
    </div>

    @if (session('success'))
        <p class="review-success" role="status">
            {{ session('success') }}
        </p>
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
            <p>
                No classes are available to display.
                Return to your enrollment plan.
            </p>
        @else
            <p>
                Each block shows a selected class and its weekly
                meeting time.
            </p>

            <div
                class="review-scroll"
                tabindex="0"
                aria-label="Weekly timetable"
            >
                <div class="review-timetable">
                    <div class="review-row">
                        <div class="review-day">Day / Time</div>

                        <div
                            class="review-hours"
                            style="grid-template-columns:
                                repeat({{ $totalHours }}, 1fr);"
                        >
                            @for ($hour = $startHour; $hour < $endHour; $hour++)
                                <div class="review-hour">
                                    {{ sprintf('%02d:00', $hour) }}
                                    <br>
                                    {{ sprintf('%02d:00', $hour + 1) }}
                                </div>
                            @endfor
                        </div>
                    </div>

                    @foreach ($days as $day)
                        <div class="review-row">
                            <div class="review-day">{{ $day }}</div>

                            <div
                                class="review-slots"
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
                                @foreach ($slots as $slot)
                                    @continue($slot['day'] !== $day)

                                    <article
                                        class="review-class"
                                        style="
                                            grid-column:
                                                {{ $slot['start_minutes']
                                                    - $startHour * 60 + 1 }}
                                                / span
                                                {{ $slot['end_minutes']
                                                    - $slot['start_minutes'] }};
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
                                            –
                                            {{ $slot['end_time'] }}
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
                        class="btn review-confirm"
                        type="submit"
                        @disabled(!$can_confirm)
                    >
                        Confirm Enrollment
                    </button>
                </form>
            </div>
        </div>
    @endunless

    @if (!$plan_confirmed && $expires_at)
        <script>
            (() => {
                const seconds = @json(max(0, (int) ceil(
                    now()->diffInSeconds(
                        \Carbon\Carbon::parse($expires_at),
                        false
                    )
                )));

                const deadline = performance.now() + seconds * 1000;
                const clock = document.getElementById('review-clock');
                const button = document.getElementById('confirm-enrollment');

                function updateClock() {
                    const remaining = Math.max(
                        0,
                        Math.ceil(
                            (deadline - performance.now()) / 1000
                        )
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
                        String(Math.floor(remaining / 60))
                            .padStart(2, '0')
                        + ':'
                        + String(remaining % 60).padStart(2, '0');
                }

                updateClock();
                setInterval(updateClock, 1000);
            })();
        </script>
    @endif
@endsection