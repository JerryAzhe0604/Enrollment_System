@extends('layouts.app')

@section('title', 'Edit Class')

@section('content')

<h1 class="page-title">Edit Class</h1>

<p class="page-description">
    Update the information for this class.
</p>


<div class="card">

    <!-- Validation Errors -->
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


    <form action="{{ route('classes.update', $class->class_id) }}"
          method="POST">

        @csrf
        @method('PUT')


        <!-- Course -->
        <div class="form-group">

            <label for="course_id">
                Course
            </label>

            <select id="course_id"
                    name="course_id"
                    class="form-control"
                    required>

                <option value="">
                    -- Select Course --
                </option>

                @foreach ($courses as $course)

                <option value="{{ $course->course_id }}"
                        {{ old('course_id', $class->course_id) == $course->course_id ? 'selected' : '' }}>

                    {{ $course->course_code }} - {{ $course->course_name }}

                </option>

                @endforeach

            </select>

        </div>


        <!-- Section -->
        <div class="form-group">

            <label for="section">
                Section
            </label>

            <select id="section"
                    name="section"
                    class="form-control"
                    required>

                <option value="Lecture"
                        {{ old('section', $class->section) == 'Lecture' ? 'selected' : '' }}>
                    Lecture
                </option>

                <option value="Practical"
                        {{ old('section', $class->section) == 'Practical' ? 'selected' : '' }}>
                    Practical
                </option>

                <option value="Tutorial"
                        {{ old('section', $class->section) == 'Tutorial' ? 'selected' : '' }}>
                    Tutorial
                </option>

            </select>

        </div>

        <div class="form-group">
            <label>Class Group</label>

            <input type="text"
                   class="form-control"
                   value="{{ $class->class_group }}"
                   readonly>

            <small class="form-help">
                Class group is assigned automatically and cannot be changed.
            </small>
        </div>


        <!-- Duration -->
        <div class="form-group">

            <label for="duration">
                Duration
            </label>

            <input type="text"
                   id="duration"
                   class="form-control"
                   readonly>

            <small class="form-help">
                Duration is automatically determined by the section.
            </small>

        </div>


        <!-- Capacity -->
        <div class="form-group">

            <label for="capacity">
                Capacity
            </label>

            <input type="number"
                   id="capacity"
                   name="capacity"
                   class="form-control"
                   min="1"
                   value="{{ old('capacity', $class->capacity) }}"
                   required>

        </div>


        <!-- Lecturer ID -->
        <div class="form-group">
            <label for="lecturer_id">Lecturer</label>

            <select name="lecturer_id"
                    id="lecturer_id"
                    class="form-control"
                    required>

                <option value="">-- Select Lecturer --</option>

                @foreach ($lecturers as $lecturer)
                <option value="{{ $lecturer['id'] }}"
                        {{ old('lecturer_id', $class->lecturer_id) == $lecturer['id'] ? 'selected' : '' }}>
                    ID: {{ $lecturer['id'] }} - {{ $lecturer['name'] }}
                </option>
                @endforeach

            </select>

            @error('lecturer_id')
            <div class="error-message">{{ $message }}</div>
            @enderror
        </div>


        <!-- Status -->
        <div class="form-group">

            <label for="status">
                Status
            </label>

            <select id="status"
                    name="status"
                    class="form-control"
                    required>

                <option value="Active"
                        {{ old('status', $class->status) == 'Active' ? 'selected' : '' }}>
                    Active
                </option>

                <option value="Cancelled"
                        {{ old('status', $class->status) == 'Cancelled' ? 'selected' : '' }}>
                    Cancelled
                </option>

            </select>

        </div>


        <!-- Buttons -->
        <div class="form-actions">

            <a href="{{ route('classes.index') }}"
               class="btn btn-secondary">
                Cancel
            </a>

            <button type="submit"
                    class="btn btn-primary">
                Update Class
            </button>

        </div>

    </form>

</div>


<!-- Automatically show duration -->
<script>

    const sectionSelect = document.getElementById('section');
    const durationInput = document.getElementById('duration');

    function updateDuration() {

        const section = sectionSelect.value;

        if (section === 'Tutorial') {
            durationInput.value = '1 Hour';
        } else if (section === 'Lecture' || section === 'Practical') {
            durationInput.value = '2 Hours';
        } else {
            durationInput.value = '';
        }
    }

    sectionSelect.addEventListener('change', updateDuration);

    // Show existing class duration when page loads
    updateDuration();

</script>

@endsection