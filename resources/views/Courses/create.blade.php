@extends('layouts.app')

@section('title', 'Create Course')

@section('content')

<h1 class="page-title">Create Course</h1>

<p class="page-description">
    Add a new course and assign it to a specific year and semester.
</p>

<div class="card">

    @if ($errors->any())

    <div class="alert-error">

        <strong>Please correct the following:</strong>

        <ul>
            @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>

    </div>

    @endif


    <form action="{{ route('courses.store') }}" method="POST">

        @csrf


        <!-- Course Code -->
        <div class="form-group">

            <label for="course_code">
                Course Code
            </label>

            <input type="text"
                   id="course_code"
                   name="course_code"
                   class="form-control"
                   value="{{ old('course_code') }}"
                   placeholder="Example: BMIT3173"
                   maxlength="20"
                   required>

        </div>


        <!-- Course Name -->
        <div class="form-group">

            <label for="course_name">
                Course Name
            </label>

            <input type="text"
                   id="course_name"
                   name="course_name"
                   class="form-control"
                   value="{{ old('course_name') }}"
                   placeholder="Example: Interactive Programming"
                   maxlength="100"
                   required>

        </div>


        <!-- Course Type -->
        <div class="form-group">

            <label for="course_type">
                Course Type
            </label>

            <select id="course_type"
                    name="course_type"
                    class="form-control"
                    required>

                <option value="">
                    -- Select Course Type --
                </option>

                <option value="Main Course"
                        {{ old('course_type') == 'Main Course' ? 'selected' : '' }}>
                    Main Course
                </option>

                <option value="Elective"
                        {{ old('course_type') == 'Elective' ? 'selected' : '' }}>
                    Elective
                </option>

            </select>

        </div>


        <!-- Credit Hour -->
        <div class="form-group">

            <label for="credit_hour">
                Credit Hour
            </label>

            <input type="number"
                   id="credit_hour"
                   name="credit_hour"
                   class="form-control"
                   value="{{ old('credit_hour') }}"
                   min="1"
                   placeholder="Example: 3"
                   required>

        </div>


        <!-- Year -->
        <div class="form-group">

            <label for="year">
                Year
            </label>

            <select id="year"
                    name="year"
                    class="form-control"
                    required>

                <option value="">
                    -- Select Year --
                </option>

                <option value="Y1"
                        {{ old('year') == 'Y1' ? 'selected' : '' }}>
                    Year 1
                </option>

                <option value="Y2"
                        {{ old('year') == 'Y2' ? 'selected' : '' }}>
                    Year 2
                </option>

                <option value="Y3"
                        {{ old('year') == 'Y3' ? 'selected' : '' }}>
                    Year 3
                </option>

            </select>

        </div>


        <!-- Semester -->
        <div class="form-group">

            <label for="semester">
                Semester
            </label>

            <select id="semester"
                    name="semester"
                    class="form-control"
                    required>

                <option value="">
                    -- Select Semester --
                </option>

                <option value="S1"
                        {{ old('semester') == 'S1' ? 'selected' : '' }}>
                    Semester 1
                </option>

                <option value="S2"
                        {{ old('semester') == 'S2' ? 'selected' : '' }}>
                    Semester 2
                </option>

                <option value="S3"
                        {{ old('semester') == 'S3' ? 'selected' : '' }}>
                    Semester 3
                </option>

            </select>

        </div>


        <!-- Buttons -->
        <div class="form-actions">

            <a href="{{ route('courses.index') }}"
               class="btn btn-secondary">
                Cancel
            </a>

            <button type="submit"
                    class="btn btn-primary">
                Create Course
            </button>

        </div>

    </form>

</div>

@endsection