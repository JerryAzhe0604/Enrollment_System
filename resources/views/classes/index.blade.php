<!DOCTYPE html>
<html>
    <head>
        <meta charset="UTF-8">
        <title>Class Management</title>
    </head>

    <body>

        <h2>Class Management</h2>
        @if (session('success'))
        <p>{{ session('success') }}</p>
        @endif

        <p>
            <a href="{{ route('classes.create') }}">Create New Class</a>
        </p>

        <table border="1" cellpadding="10">
            <tr>
                <th>Class ID</th>
                <th>Class Name</th>
                <th>Section</th>
                <th>Capacity</th>
                <th>Lecturer ID</th>
                <th>Status</th>
            </tr>

            @foreach ($classes as $class)
            <tr>
                <td>{{ $class->class_id }}</td>
                <td>{{ $class->class_name }}</td>
                <td>{{ $class->section }}</td>
                <td>{{ $class->capacity }}</td>
                <td>{{ $class->lecturer_id }}</td>
                <td>{{ $class->status }}</td>
                <td>
                    <a href="{{ route('classes.edit', $class->class_id) }}">
                        Edit
                    </a>

                    <form action="{{ route('classes.delete', $class->class_id) }}"
                          method="POST"
                          style="display:inline;">

                        @csrf
                        @method('DELETE')

                        <button type="submit"
                                onclick="return confirm('Are you sure you want to delete this class?')">
                            Delete
                        </button>

                    </form>

                </td>
            </tr>
            @endforeach

        </table>

    </body>
</html>