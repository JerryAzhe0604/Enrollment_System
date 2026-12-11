@extends('layouts.app')

@section('title', 'Create Class Schedule')

@section('content')

<h1 class="page-title">Create Class Schedule</h1>

<p class="page-description">
    Create a recurring class schedule for a fixed 13-week semester.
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

            <label for="class_id">
                Class
            </label>

            <select id="class_id"
                    name="class_id"
                    class="form-control"
                    required>

                <option value="">
                    -- Select Class --
                </option>

                @foreach ($classes as $class)

                <option value="{{ $class->class_id }}"
                        data-section="{{ $class->section }}"
                        {{ old('class_id') == $class->class_id ? 'selected' : '' }}>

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


        {{-- Start Date --}}
        <div class="form-group">

            <label for="start_date">
                Start Date
            </label>

            <input type="date"
                   id="start_date"
                   name="start_date"
                   class="form-control"
                   value="{{ old('start_date') }}"
                   required>

        </div>


        {{-- Day --}}
        <div class="form-group">

            <label for="display_day">
                Day
            </label>

            <input type="text"
                   id="display_day"
                   class="form-control"
                   value="Select a start date"
                   readonly>

        </div>


        {{-- Semester Duration --}}
        <div class="form-group">

            <label>
                Schedule Duration
            </label>

            <input type="text"
                   class="form-control"
                   value="13 Weeks"
                   readonly>

        </div>


        {{-- End Date --}}
        <div class="form-group">

            <label for="end_date">
                End Date (Week 13)
            </label>

            <input type="text"
                   id="end_date"
                   class="form-control"
                   value="Select a start date"
                   readonly>

        </div>


        {{-- Start Time --}}
        <div class="form-group">

            <label for="start_time">
                Start Time
            </label>

            <input type="time"
                   id="start_time"
                   name="start_time"
                   class="form-control"
                   value="{{ old('start_time') }}"
                   required>

        </div>


        {{-- Duration --}}
        <div class="form-group">

            <label for="duration">
                Class Duration
            </label>

            <input type="text"
                   id="duration"
                   class="form-control"
                   value="Select a class first"
                   readonly>

        </div>


        {{-- End Time --}}
        <div class="form-group">

            <label for="end_time">
                End Time
            </label>

            <input type="text"
                   id="end_time"
                   class="form-control"
                   value="Select a class and start time"
                   readonly>

        </div>


        {{-- Classroom --}}
        <div class="form-group">

            <label for="classroom">
                Classroom
            </label>

            <input type="text"
                   id="classroom"
                   name="classroom"
                   class="form-control"
                   value="{{ old('classroom') }}"
                   placeholder="Example: Lab 1"
                   maxlength="30"
                   required>

        </div>


        {{-- Status --}}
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

                <option value="Inactive"
                        {{ old('status') == 'Inactive' ? 'selected' : '' }}>
                    Inactive
                </option>

            </select>

        </div>


        {{-- Buttons --}}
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

    const classSelect =
            document.getElementById('class_id');

    const startDateInput =
            document.getElementById('start_date');

    const displayDayInput =
            document.getElementById('display_day');

    const endDateInput =
            document.getElementById('end_date');

    const startTimeInput =
            document.getElementById('start_time');

    const durationInput =
            document.getElementById('duration');

    const endTimeInput =
            document.getElementById('end_time');


    /*
     |--------------------------------------------------------------------------
     | Update 13-week date information
     |--------------------------------------------------------------------------
     */

    function updateDateDetails() {

        if (!startDateInput.value) {

            displayDayInput.value =
                    'Select a start date';

            endDateInput.value =
                    'Select a start date';

            return;
        }


        const startDate =
                new Date(startDateInput.value + 'T00:00:00');


        const days = [
            'Sunday',
            'Monday',
            'Tuesday',
            'Wednesday',
            'Thursday',
            'Friday',
            'Saturday'
        ];


        const dayName =
                days[startDate.getDay()];


        displayDayInput.value =
                dayName;


        /*
         * Week 1 = Start Date
         * Week 13 = Start Date + 12 weeks
         * 12 weeks = 84 days
         */

        const endDate =
                new Date(startDate);

        endDate.setDate(
                endDate.getDate() + 84
                );


        endDateInput.value =
                endDate.toLocaleDateString(
                        'en-GB'
                        );
    }


    /*
     |--------------------------------------------------------------------------
     | Update class duration and end time
     |--------------------------------------------------------------------------
     */

    function updateScheduleDetails() {

        const selectedOption =
                classSelect.options[
                        classSelect.selectedIndex
                ];


        const section =
                selectedOption.getAttribute(
                        'data-section'
                        );


        let duration = 0;


        if (
                section === 'Lecture' ||
                section === 'Practical'
                ) {

            duration = 2;

        } else if (
                section === 'Tutorial'
                ) {

            duration = 1;
        }


        if (duration > 0) {

            durationInput.value =
                    duration +
                    (duration === 1
                            ? ' Hour'
                            : ' Hours');

        } else {

            durationInput.value =
                    'Select a class first';
        }


        if (
                startTimeInput.value &&
                duration > 0
                ) {

            const [hours, minutes] =
                    startTimeInput.value
                    .split(':')
                    .map(Number);


            const endDate =
                    new Date();

            endDate.setHours(
                    hours + duration
                    );

            endDate.setMinutes(
                    minutes
                    );


            let endHours =
                    endDate.getHours();

            const endMinutes =
                    endDate.getMinutes();


            const period =
                    endHours >= 12
                    ? 'PM'
                    : 'AM';


            endHours =
                    endHours % 12 || 12;


            endTimeInput.value =
                    endHours +
                    ':' +
                    String(endMinutes)
                    .padStart(2, '0') +
                    ' ' +
                    period;

        } else {

            endTimeInput.value =
                    'Select a class and start time';
        }
    }


    startDateInput.addEventListener(
            'change',
            updateDateDetails
            );


    classSelect.addEventListener(
            'change',
            updateScheduleDetails
            );


    startTimeInput.addEventListener(
            'change',
            updateScheduleDetails
            );


    /*
     |--------------------------------------------------------------------------
     | Restore display after validation error
     |--------------------------------------------------------------------------
     */

    updateDateDetails();

    updateScheduleDetails();

</script>

@endsection