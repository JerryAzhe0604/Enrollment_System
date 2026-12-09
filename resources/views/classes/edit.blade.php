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

        <div class="form-group">

            <label for="course_code">
                Course Code
            </label>

            <input type="text"
                   id="course_code"
                   name="course_code"
                   class="form-control"
                   value="{{ old('course_code', $class->course_code) }}">

        </div>


        <!-- Class Name -->
        <div class="form-group">

            <label for="class_name">
                Class Name
            </label>

            <input type="text"
                   id="class_name"
                   name="class_name"
                   class="form-control"
                   value="{{ old('class_name', $class->class_name) }}">

        </div>


        <!-- Section -->
        <div class="form-group">

            <label for="section">
                Section
            </label>

            <input type="text"
                   id="section"
                   name="section"
                   class="form-control"
                   value="{{ old('section', $class->section) }}">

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
                   value="{{ old('capacity', $class->capacity) }}">

        </div>


        <!-- Lecturer ID -->
        <div class="form-group">

            <label for="lecturer_id">
                Lecturer ID
            </label>

            <input type="number"
                   id="lecturer_id"
                   name="lecturer_id"
                   class="form-control"
                   value="{{ old('lecturer_id', $class->lecturer_id) }}">

            <small class="form-help">
                Lecturer selection will be changed to a dropdown later.
            </small>

        </div>


        <!-- Status -->
        <div class="form-group">

            <label for="status">
                Status
            </label>

            <select id="status"
                    name="status"
                    class="form-control">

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

@endsection