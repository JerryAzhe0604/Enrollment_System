@extends('layouts.app')

@section('title', 'Create Class Schedule')

@section('content')

<h1 class="page-title">Create Class Schedule</h1>

<p class="page-description">
    Assign a time and classroom to a class.
</p>

<div class="card">

    @if ($errors->any())
    <div class="alert-error">
        <strong>Please correct the following errors:</strong>

        <ul>
            @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <form action="{{ route('class-schedules.store') }}" method="POST">
        @csrf

        {{-- Class --}}
        <div class="form-group">

            <label for="class_id">Class</label>

            <select id="class_id"
                    name="class_id"
                    class="form-control"
                    required>

                <option value="">
                    -- Select Class --
                </option>

                @foreach ($classes as $class)

                <option value="{{ $class->class_id }}"
                        data-section="{{ $class->section }}">

                    {{ $class->course->course_code }}
                    -
                    {{ $class->course->course_name }}
                    -
                    {{ $class->section }}
                    {{ $class->class_group }}

                </option>

                @endforeach

            </select>

        </div>


        {{-- Day --}}
        <div class="form-group">

            <label for="day">Day</label>

            <select id="day"
                    name="day"
                    class="form-control"
                    required>

                <option value="">-- Select Day --</option>

                <option value="Monday">Monday</option>
                <option value="Tuesday">Tuesday</option>
                <option value="Wednesday">Wednesday</option>
                <option value="Thursday">Thursday</option>
                <option value="Friday">Friday</option>
                <option value="Saturday">Saturday</option>
            </select>

        </div>


        {{-- Start Time --}}
        <div class="form-group">

            <label for="start_time">Start Time</label>

            <input type="time"
                   id="start_time"
                   name="start_time"
                   class="form-control"
                   required>

        </div>


        {{-- Duration --}}
        <div class="form-group">

            <label for="duration">Duration</label>

            <input type="text"
                   id="duration"
                   class="form-control"
                   value="Select a class first"
                   readonly>

        </div>


        {{-- End Time --}}
        <div class="form-group">

            <label for="end_time">End Time</label>

            <input type="text"
                   id="end_time"
                   class="form-control"
                   value="Select a class and start time"
                   readonly>

        </div>


        {{-- Classroom --}}
        <div class="form-group">

            <label for="classroom">Classroom</label>

            <input type="text"
                   id="classroom"
                   name="classroom"
                   class="form-control"
                   placeholder="Example: Lab 1"
                   maxlength="30"
                   required>

        </div>


        {{-- Status --}}
        <div class="form-group">

            <label for="status">Status</label>

            <select id="status"
                    name="status"
                    class="form-control"
                    required>

                <option value="Active">Active</option>
                <option value="Inactive">Inactive</option>

            </select>

        </div>


        <div class="form-actions">

            <a href="{{ route('class-schedules.index') }}"
               class="btn btn-secondary">
                Cancel
            </a>

            <button type="submit"
                    class="btn btn-primary">
                Create Schedule
            </button>

        </div>

    </form>

</div>


<script>

    const classSelect = document.getElementById('class_id');
    const startTimeInput = document.getElementById('start_time');
    const durationInput = document.getElementById('duration');
    const endTimeInput = document.getElementById('end_time');


    function updateScheduleDetails() {

        const selectedOption =
                classSelect.options[classSelect.selectedIndex];

        const section =
                selectedOption.getAttribute('data-section');

        let duration = 0;


        if (section === 'Lecture' ||
                section === 'Practical') {

            duration = 2;

        } else if (section === 'Tutorial') {

            duration = 1;

        }


        if (duration > 0) {

            durationInput.value =
                    duration + (duration === 1 ? ' Hour' : ' Hours');

        } else {

            durationInput.value =
                    'Select a class first';

        }


        if (startTimeInput.value && duration > 0) {

            const [hours, minutes] =
                    startTimeInput.value.split(':').map(Number);

            const endDate = new Date();

            endDate.setHours(hours + duration);
            endDate.setMinutes(minutes);


            let endHours = endDate.getHours();
            const endMinutes = endDate.getMinutes();

            const period =
                    endHours >= 12 ? 'PM' : 'AM';

            endHours = endHours % 12 || 12;


            endTimeInput.value =
                    endHours +
                    ':' +
                    String(endMinutes).padStart(2, '0') +
                    ' ' +
                    period;

        } else {

            endTimeInput.value =
                    'Select a class and start time';

        }

    }


    classSelect.addEventListener(
            'change',
            updateScheduleDetails
            );

    startTimeInput.addEventListener(
            'change',
            updateScheduleDetails
            );

</script>

@endsection