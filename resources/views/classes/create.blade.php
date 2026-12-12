@extends('layouts.app')

@section('title', 'Create Class')

@section('content')

<h1 class="page-title">Create Class</h1>

<p class="page-description">
    Create a new class for the enrollment system.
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


    <form action="{{ route('classes.store') }}" method="POST">

        @csrf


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
                        {{ old('course_id') == $course->course_id ? 'selected' : '' }}>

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

                <option value="">
                    -- Select Section --
                </option>

                <option value="Lecture"
                        {{ old('section') == 'Lecture' ? 'selected' : '' }}>
                    Lecture
                </option>

                <option value="Practical"
                        {{ old('section') == 'Practical' ? 'selected' : '' }}>
                    Practical
                </option>

                <option value="Tutorial"
                        {{ old('section') == 'Tutorial' ? 'selected' : '' }}>
                    Tutorial
                </option>

            </select>

        </div>

        <!-- Class Group -->
        <div class="form-group">
            <label for="class_group">Class Group</label>

            <input type="text"
                   id="class_group"
                   class="form-control"
                   value="Select a section first"
                   readonly>

            <small class="form-help">
                The class group will be assigned automatically.
            </small>
        </div>


        <!-- Duration -->
        <div class="form-group">

            <label>
                Duration
            </label>

            <input type="text"
                   id="duration"
                   class="form-control"
                   value="Select a section first"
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
                   value="{{ old('capacity') }}"
                   placeholder="Example: 30"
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
                        {{ old('lecturer_id') == $lecturer['id'] ? 'selected' : '' }}>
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
                        {{ old('status', 'Active') == 'Active' ? 'selected' : '' }}>
                    Active
                </option>

                <option value="Cancelled"
                        {{ old('status') == 'Cancelled' ? 'selected' : '' }}>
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
                Create Class
            </button>

        </div>

    </form>

</div>


<!-- Automatically show duration -->
<script>
    const sectionSelect = document.getElementById('section');
    const durationInput = document.getElementById('duration');
    const capacityInput = document.getElementById('capacity');
    const groupInput = document.getElementById('class_group');

    function updateSectionRules() {

        const section = sectionSelect.value;

        // Duration + Group Preview
        if (section === 'Lecture') {
            durationInput.value = '2 Hours';
            groupInput.value = 'Automatically assigned';
        } else if (section === 'Practical') {
            durationInput.value = '2 Hours';
            groupInput.value = 'Automatically assigned';
        } else if (section === 'Tutorial') {
            durationInput.value = '1 Hour';
            groupInput.value = 'Automatically assigned';
        } else {
            durationInput.value = 'Select a section first';
            groupInput.value = 'Select a section first';
        }

        // Capacity Rule
        if (section === 'Practical' || section === 'Tutorial') {

            capacityInput.max = 25;

            if (parseInt(capacityInput.value) > 25) {
                capacityInput.value = 25;
            }
        } else {
            capacityInput.removeAttribute('max');
        }
    }

    sectionSelect.addEventListener('change', updateSectionRules);

    updateSectionRules();
</script>

@endsection