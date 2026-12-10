@extends('layouts.app')

@section('title', 'Edit Class Schedule')

@section('content')

<h1 class="page-title">Edit Class Schedule</h1>

<p class="page-description">
    Update the class schedule, time or classroom.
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

    <form action="{{ route('class-schedules.update', $schedule->schedule_id) }}"
          method="POST">

        @csrf
        @method('PUT')


        <div class="form-group">
            <label for="class_id">Class</label>

            <select id="class_id"
                    name="class_id"
                    class="form-control"
                    required>

                @foreach ($classes as $class)

                <option value="{{ $class->class_id }}"
                        data-section="{{ $class->section }}"
                        {{ old('class_id', $schedule->class_id) == $class->class_id
                    ? 'selected'
                    : '' }}>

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


        <div class="form-group">
            <label for="day">Day</label>

            <select id="day"
                    name="day"
                    class="form-control"
                    required>

                @foreach (
                ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday']
                as $day
                )

                <option value="{{ $day }}"
                        {{ old('day', $schedule->day) == $day
                    ? 'selected'
                    : '' }}>

                    {{ $day }}

                </option>

                @endforeach

            </select>
        </div>


        <div class="form-group">
            <label for="start_time">Start Time</label>

            <input type="time"
                   id="start_time"
                   name="start_time"
                   class="form-control"
                   value="{{ old('start_time', substr($schedule->start_time, 0, 5)) }}"
                   required>
        </div>


        <div class="form-group">
            <label for="duration">Duration</label>

            <input type="text"
                   id="duration"
                   class="form-control"
                   readonly>
        </div>


        <div class="form-group">
            <label for="end_time">End Time</label>

            <input type="text"
                   id="end_time"
                   class="form-control"
                   readonly>
        </div>


        <div class="form-group">
            <label for="classroom">Classroom</label>

            <input type="text"
                   id="classroom"
                   name="classroom"
                   class="form-control"
                   value="{{ old('classroom', $schedule->classroom) }}"
                   maxlength="30"
                   required>
        </div>


        <div class="form-group">
            <label for="status">Status</label>

            <select id="status"
                    name="status"
                    class="form-control"
                    required>

                <option value="Active"
                        {{ old('status', $schedule->status) == 'Active'
                    ? 'selected'
                    : '' }}>
                    Active
                </option>

                <option value="Inactive"
                        {{ old('status', $schedule->status) == 'Inactive'
                    ? 'selected'
                    : '' }}>
                    Inactive
                </option>

            </select>
        </div>


        <div class="form-actions">

            <a href="{{ route('class-schedules.index') }}"
               class="btn btn-secondary">
                Cancel
            </a>

            <button type="submit"
                    class="btn btn-primary">
                Update Schedule
            </button>

        </div>

    </form>

</div>


<script>

    const classSelect =
            document.getElementById('class_id');

    const startTimeInput =
            document.getElementById('start_time');

    const durationInput =
            document.getElementById('duration');

    const endTimeInput =
            document.getElementById('end_time');


    function updateScheduleDetails() {

        const selectedOption =
                classSelect.options[classSelect.selectedIndex];

        const section =
                selectedOption.getAttribute('data-section');

        let duration = 0;


        if (
                section === 'Lecture' ||
                section === 'Practical'
                ) {
            duration = 2;
        } else if (section === 'Tutorial') {
            duration = 1;
        }


        if (duration > 0) {

            durationInput.value =
                    duration +
                    (duration === 1 ? ' Hour' : ' Hours');

        } else {

            durationInput.value =
                    'Select a class first';

        }


        if (startTimeInput.value && duration > 0) {

            const [hours, minutes] =
                    startTimeInput.value
                    .split(':')
                    .map(Number);

            const endDate = new Date();

            endDate.setHours(hours + duration);
            endDate.setMinutes(minutes);


            let endHours =
                    endDate.getHours();

            const endMinutes =
                    endDate.getMinutes();

            const period =
                    endHours >= 12 ? 'PM' : 'AM';

            endHours =
                    endHours % 12 || 12;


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


    // Calculate existing duration/end time when page first loads
    updateScheduleDetails();

</script>

@endsection