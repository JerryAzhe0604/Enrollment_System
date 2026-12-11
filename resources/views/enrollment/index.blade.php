@extends('enrollment.layout')

@section('title', 'My Enrollment')

@section('content')
<h1>My Enrollment</h1>

<p>Select classes for your main courses and chosen electives.</p>

@if (!$enrollment_eligible)
<div class="warning">
    You can view courses, but your account is currently
    restricted from enrolling. Please contact the administrator.
</div>
@endif

<div class="summary">
    <div class="card">
        <h3>Current Term</h3>
        <p>Year {{ $study_year }}, Semester {{ $semester }}</p>
    </div>

    <div class="card">
        <h3>Main Course Credits</h3>
        <p>{{ $main_credit_hours }} credit hours</p>
    </div>

    <div class="card">
        <h3>Required Total Credits</h3>
        <p>
            {{ $minimum_credit_hours }}–{{ $maximum_credit_hours }}
            credit hours
        </p>
    </div>
</div>

@foreach (['Main Course', 'Elective'] as $courseType)
<div class="card">
    <h2>
        {{ $courseType === 'Main Course'
                    ? 'Main Courses'
                    : 'Elective Courses' }}
    </h2>

    @if ($courseType === 'Main Course')
    <p>All main courses must be completed in your plan.</p>
    @else
    <p>
        Choose electives as needed to reach the required
        total credits.
    </p>
    @endif

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Course Code</th>
                    <th>Course Name</th>
                    <th>Type</th>
                    <th>Credit Hours</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($courses->where('course_type', $courseType) as $course)
                <tr>
                    <td>{{ $course->course_code }}</td>
                    <td>{{ $course->course_name }}</td>
                    <td>{{ $course->course_type }}</td>
                    <td>{{ $course->credit_hour }}</td>
                    <td>
                        <a
                            class="btn"
                            href="{{ route('enrollment.course', $course->course_id) }}"
                            target="_blank"
                            rel="noopener"
                            >
                            View Classes
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5">
                        No courses available in this category.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endforeach
@endsection