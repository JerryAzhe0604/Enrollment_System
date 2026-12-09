@extends('layouts.app')

@section('title', 'Class Management')

@section('content')

    <!-- Page Header -->
    <h1 class="page-title">Class Management</h1>

    <p class="page-description">
        Manage university classes, sections, capacity and lecturers.
    </p>


    <!-- Success Message -->
    @if (session('success'))

        <div class="alert-success">
            {{ session('success') }}
        </div>

    @endif


    <!-- Class Management Card -->
    <div class="card">

        <!-- Create Class Button -->
        <a href="{{ route('classes.create') }}"
           class="btn btn-primary">
            + Create New Class
        </a>


        <!-- Classes Table -->
        <table>

            <thead>

                <tr>
                    <th>Class ID</th>
                    <th>Class Name</th>
                    <th>Section</th>
                    <th>Capacity</th>
                    <th>Lecturer ID</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>

            </thead>


            <tbody>

                @forelse ($classes as $class)

                    <tr>

                        <td>
                            {{ $class->class_id }}
                        </td>

                        <td>
                            {{ $class->class_name }}
                        </td>

                        <td>
                            {{ $class->section }}
                        </td>

                        <td>
                            {{ $class->capacity }}
                        </td>

                        <td>
                            {{ $class->lecturer_id }}
                        </td>


                        <!-- Status -->
                        <td>

                            @if ($class->status == 'Active')

                                <span class="status-active">
                                    Active
                                </span>

                            @else

                                <span class="status-cancelled">
                                    {{ $class->status }}
                                </span>

                            @endif

                        </td>


                        <!-- Actions -->
                        <td>

                            <!-- Edit -->
                            <a href="{{ route('classes.edit', $class->class_id) }}"
                               class="btn btn-edit">
                                Edit
                            </a>


                            <!-- Delete -->
                            <form action="{{ route('classes.delete', $class->class_id) }}"
                                  method="POST"
                                  style="display: inline;">

                                @csrf
                                @method('DELETE')

                                <button type="submit"
                                        class="btn btn-delete"
                                        onclick="return confirm('Are you sure you want to delete this class?')">
                                    Delete
                                </button>

                            </form>

                        </td>

                    </tr>

                @empty

                    <!-- No Classes -->
                    <tr>

                        <td colspan="7"
                            style="text-align: center; padding: 30px; color: #777;">

                            No classes found.

                        </td>

                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

@endsection