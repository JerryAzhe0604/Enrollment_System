@extends('enrollment.layout')

@section('title', 'My Enrollment')

@section('content')
@php
$activeTab = request()->query('tab') === 'reservations'
? 'reservations'
: 'courses';

$reservationCount = $selection_rows->count();
$attentionCount = $selection_rows
->where('usable', false)
->count();
@endphp

<style>
    .enrollment-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 8px;
    }

    .enrollment-heading h1 {
        margin: 0;
    }

    .enrollment-intro {
        margin-bottom: 22px;
        color: #526174;
    }

    .enrollment-summary {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 20px;
    }

    .enrollment-metric-label {
        margin: 0 0 8px;
        color: #526174;
        font-size: 14px;
    }

    .enrollment-metric-value {
        margin: 0;
        font-size: 20px;
        font-weight: bold;
        color: #1e3a5f;
    }

    .enrollment-note {
        margin-top: 8px;
        color: #526174;
        font-size: 13px;
    }

    .enrollment-badge {
        display: inline-block;
        padding: 6px 10px;
        border-radius: 20px;
        font-size: 13px;
        font-weight: bold;
        background: #e8eef5;
        color: #1e3a5f;
    }

    .enrollment-badge-success {
        background: #e5f3e9;
        color: #22623a;
    }

    .enrollment-badge-warning {
        background: #fff2cd;
        color: #765500;
    }

    .enrollment-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 20px;
    }

    .enrollment-tab {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 12px 18px;
        border: 1px solid #ccd6e2;
        border-radius: 6px;
        background: white;
        color: #1e3a5f;
        text-decoration: none;
        font-weight: bold;
    }

    .enrollment-tab[aria-current="page"] {
        background: #1e3a5f;
        border-color: #1e3a5f;
        color: white;
    }

    .enrollment-tab-count {
        padding: 2px 7px;
        border-radius: 12px;
        background: #e8eef5;
        color: #1e3a5f;
        font-size: 12px;
    }

    .enrollment-section-heading {
        margin-top: 0;
    }

    .enrollment-table {
        min-width: 720px;
    }

    .enrollment-table th,
    .enrollment-table td {
        vertical-align: middle;
        padding: 12px;
    }

    .enrollment-course-name {
        display: block;
        margin-top: 5px;
        color: #526174;
        font-size: 13px;
    }

    .enrollment-progress-count {
        margin: 0 0 8px;
        font-size: 13px;
        font-weight: bold;
    }

    .enrollment-progress-items {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
    }

    .enrollment-progress-item {
        display: inline-block;
        padding: 5px 8px;
        border-radius: 4px;
        background: #f0f3f7;
        color: #526174;
        font-size: 12px;
    }

    .enrollment-progress-item-selected {
        background: #e5f3e9;
        color: #22623a;
    }

    .enrollment-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }

    .enrollment-actions form {
        margin: 0;
    }

    .enrollment-remove {
        padding: 8px 12px;
        border: 1px solid #d8a7ac;
        border-radius: 5px;
        background: white;
        color: #9a2534;
        font: inherit;
        cursor: pointer;
    }

    .enrollment-empty {
        padding: 28px 12px;
        text-align: center;
        color: #526174;
    }

    .enrollment-tab:focus-visible,
    .enrollment-remove:focus-visible {
        outline: 3px solid #6297cf;
        outline-offset: 3px;
    }

    @media (max-width: 850px) {
        .enrollment-summary {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 480px) {
        .enrollment-summary {
            grid-template-columns: 1fr;
        }

        .enrollment-tab {
            justify-content: center;
            flex: 1;
            padding: 12px;
        }
    }
</style>

<div class="enrollment-heading">
    <h1>My Enrollment</h1>

    <span class="enrollment-badge {{
            $plan_confirmed ? 'enrollment-badge-success' : ''
          }}">
        {{ $plan_confirmed ? 'Confirmed' : 'Draft' }}
    </span>
</div>

<p class="enrollment-intro">
    Choose your classes and review your reservations.
</p>

@if (!$enrollment_eligible)
<div class="warning" role="alert">
    You can view courses, but your account is currently
    restricted from enrolling. Please contact the administrator.
</div>
@endif

@if (session('success'))
<div class="card" role="status">
    {{ session('success') }}
</div>
@endif

<div class="card enrollment-summary">
    <div>
        <p class="enrollment-metric-label">Current Term</p>
        <p class="enrollment-metric-value">
            Year {{ $study_year }}, Semester {{ $semester }}
        </p>
    </div>

    <div>
        <p class="enrollment-metric-label">Main Course Credits</p>
        <p class="enrollment-metric-value">
            {{ $main_credit_hours }}
        </p>
    </div>

    <div>
        <p class="enrollment-metric-label">Selected Course Credits</p>
        <p class="enrollment-metric-value">
            {{ $completed_course_credits }}
        </p>
        <div class="enrollment-note">
            Counts courses with all required class types selected.
        </div>
    </div>

    <div>
        <p class="enrollment-metric-label">Required Total Credits</p>
        <p class="enrollment-metric-value">
            {{ $minimum_credit_hours }}–{{ $maximum_credit_hours }}
        </p>
    </div>
</div>

<div class="enrollment-tabs" aria-label="Enrollment views">
    <a
        class="enrollment-tab"
        href="{{ route('enrollment.index') }}"
        @if ($activeTab === 'courses')
        aria-current="page"
        @endif
        >
        Choose Courses
    </a>

    <a
        class="enrollment-tab"
        href="{{ route('enrollment.index', [
                'tab' => 'reservations',
            ]) }}"
        @if ($activeTab === 'reservations')
        aria-current="page"
        @endif
        >
        {{ $plan_confirmed ? 'Selected Classes' : 'Reserved Classes' }}

        <span class="enrollment-tab-count">
            {{ $reservationCount }}
        </span>
    </a>

    <a
        class="enrollment-tab"
        href="{{ route('enrollment.review') }}"
        >
        {{ $plan_confirmed
        ? 'View Final Timetable'
        : 'Review & Confirm' }}
    </a>
</div>

@if ($attentionCount > 0)
<div class="warning" role="status">
    {{ $attentionCount }}
    selected {{ $attentionCount === 1 ? 'class needs' : 'classes need' }}
    attention.

    @if ($activeTab === 'courses')
    <a href="{{ route('enrollment.index', [
                    'tab' => 'reservations',
                ]) }}">
        Review selected classes
    </a>
    @endif
</div>
@endif

@if ($activeTab === 'courses')
@foreach (['Main Course', 'Elective'] as $courseType)
<div class="card">
    <h2 class="enrollment-section-heading">
        {{ $courseType === 'Main Course'
                        ? 'Main Courses'
                        : 'Elective Courses' }}
    </h2>

    @if ($courseType === 'Main Course')
    <p>Select all required class types for each main course.</p>
    @else
    <p>
        Choose electives to reach the required total credits.
    </p>
    @endif

    <div class="table-wrap">
        <table class="enrollment-table">
            <thead>
                <tr>
                    <th>Course</th>
                    <th>Credits</th>
                    <th>Selection Progress</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>
                @forelse (
                $courses->where('course_type', $courseType)
                as $course
                )
                @php
                $progress =
                $course_progress[$course->course_id];
                @endphp

                <tr>
                    <td>
                        <strong>
                            {{ $course->course_code }}
                        </strong>

                        <span class="enrollment-course-name">
                            {{ $course->course_name }}
                        </span>
                    </td>

                    <td>{{ $course->credit_hour }}</td>

                    <td>
                        <p class="enrollment-progress-count">
                            {{ $progress['selected_count'] }}
                            / {{ $progress['required_count'] }}
                            class types selected
                        </p>

                        <div class="enrollment-progress-items">
                            @forelse (
                            $progress['required_sections']
                            as $classType
                            )
                            @php
                            $group =
                            $progress['groups'][$classType]
                            ?? null;
                            @endphp

                            <span class="
                                  enrollment-progress-item
                                  {{ $group !== null
                                                        ? 'enrollment-progress-item-selected'
                                                        : '' }}
                                  ">
                                {{ $classType }}:
                                {{ $group ?? 'Not selected' }}
                            </span>
                            @empty
                            <span>
                                Class requirements unavailable.
                            </span>
                            @endforelse
                        </div>
                    </td>

                    <td>
                        <a
                            class="btn"
                            href="{{ route(
                                                'enrollment.course',
                                                $course->course_id
                                            ) }}"
                            >
                            {{ $plan_confirmed
                                                ? 'View Classes'
                                                : 'Choose / Change' }}
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" class="enrollment-empty">
                        No courses available in this category.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endforeach
@else
<div class="card">
    <h2 class="enrollment-section-heading">
        {{ $plan_confirmed
                    ? 'My Selected Classes'
                    : 'My Reserved Classes' }}
    </h2>

    @if ($plan_confirmed)
    <p>Your plan is confirmed. Selections are locked.</p>
    @else
    <p>
        These seats are temporarily reserved.
        You can change or remove a class before confirmation.
    </p>
    @endif

    <div class="table-wrap">
        <table class="enrollment-table">
            <thead>
                <tr>
                    <th>Course</th>
                    <th>Selected Class</th>
                    <th>Schedule</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($selection_rows as $row)
                <tr>
                    <td>
                        <strong>{{ $row['course_code'] }}</strong>
                    </td>

                    <td>
                        {{ $row['section'] }}
                        {{ $row['class_group'] }}
                    </td>

                    <td>
                        {{ $row['day'] }}
                        <br>
                        {{ $row['time'] }}
                    </td>

                    <td>
                        @if (!$row['usable'])
                        <span class="
                              enrollment-badge
                              enrollment-badge-warning
                              ">
                            Needs attention
                        </span>
                        @else
                        <span class="
                              enrollment-badge
                              enrollment-badge-success
                              ">
                            {{ $plan_confirmed
                                                ? 'Confirmed'
                                                : 'Reserved' }}
                        </span>
                        @endif
                    </td>

                    <td>
                        <div class="enrollment-actions">
                            @if ($row['usable'])
                            <a href="{{ route(
                                                'enrollment.timeslots',
                                                [
                                                    'courseId' => $row['course_id'],
                                                    'section' => $row['section'],
                                                ]
                                            ) }}">
                                {{ $plan_confirmed
                                                    ? 'View'
                                                    : 'Change' }}
                            </a>
                            @endif

                            @unless ($plan_confirmed)
                            <form
                                method="POST"
                                action="{{ route(
                                                    'enrollment.remove',
                                                    $row['class_id']
                                                ) }}"
                                >
                                @csrf
                                @method('DELETE')

                                <input
                                    type="hidden"
                                    name="return_to_overview"
                                    value="1"
                                    >

                                <button
                                    type="submit"
                                    class="enrollment-remove"
                                    >
                                    Remove
                                </button>
                            </form>
                            @endunless
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="enrollment-empty">
                        <p>No active reservations yet.</p>

                        <a
                            class="btn"
                            href="{{ route('enrollment.index') }}"
                            >
                            Choose Courses
                        </a>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif
@endsection