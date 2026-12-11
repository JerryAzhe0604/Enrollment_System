@extends('layouts.app')

@section('title', 'Edit Course')

@section('content')

<h1 class="page-title">Edit Course</h1>

<p class="page-description">
    Update the information, year and semester for this course.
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


    <form action="{{ route('courses.update', $course->course_id) }}"
          method="POST">

        @csrf
        @method('PUT')


        <!-- Course Code -->
        <div class="form-group">

            <label for="course_code">
                Course Code
            </label>

            <input type="text"
                   id="course_code"
                   name="course_code"
                   class="form-control"
                   value="{{ old('course_code', $course->course_code) }}"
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
                   value="{{ old('course_name', $course->course_name) }}"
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

                <option value="Main Course"
                        {{ old('course_type', $course->course_type) == 'Main Course' ? 'selected' : '' }}>
                    Main Course
                </option>

                <option value="Elective"
                        {{ old('course_type', $course->course_type) == 'Elective' ? 'selected' : '' }}>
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
                   value="{{ old('credit_hour', $course->credit_hour) }}"
                   min="1"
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

                <option value="Y1"
                        {{ old('year', $course->year) == 'Y1' ? 'selected' : '' }}>
                    Year 1
                </option>

                <option value="Y2"
                        {{ old('year', $course->year) == 'Y2' ? 'selected' : '' }}>
                    Year 2
                </option>

                <option value="Y3"
                        {{ old('year', $course->year) == 'Y3' ? 'selected' : '' }}>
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

                <option value="S1"
                        {{ old('semester', $course->semester) == 'S1' ? 'selected' : '' }}>
                    Semester 1
                </option>

                <option value="S2"
                        {{ old('semester', $course->semester) == 'S2' ? 'selected' : '' }}>
                    Semester 2
                </option>

                <option value="S3"
                        {{ old('semester', $course->semester) == 'S3' ? 'selected' : '' }}>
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
                Update Course
            </button>

        </div>

    </form>

</div>

@endsection