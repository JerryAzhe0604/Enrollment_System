@extends('enrollment.layout')

@section('title', 'Course Classes')

@section('content')
<div class="card">
    <h1>{{ $course->course_code }}</h1>
    <h2>{{ $course->course_name }}</h2>

    <p>Course Type: {{ $course->course_type }}</p>
    <p>Credit Hours: {{ $course->credit_hour }}</p>
</div>

<div class="card">
    <h2>Required Class Types</h2>

    <p>Select one class group for each required class type.</p>

    <ul>
        @forelse ($required_sections as $section)
        <li>
            <a
                class="btn"
                href="{{ route('enrollment.timeslots', [
                    'courseId' => $course->course_id,
                    'section' => $section,
                ]) }}"
                >
                View {{ $section }} Timeslots
            </a>
        </li>
        @empty
        <li>
            Class requirements are unavailable.
            Please contact the administrator.
        </li>
        @endforelse
    </ul>
</div>
@endsection