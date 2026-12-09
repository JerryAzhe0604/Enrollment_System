<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Create Class</title>
</head>

<body>

    <h2>Create Class</h2>

    @if ($errors->any())
        <div>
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

        <p>
            Class Name:
            <input type="text"
                   name="class_name"
                   value="{{ old('class_name') }}">
        </p>

        <p>
            Section:
            <input type="text"
                   name="section"
                   value="{{ old('section') }}">
        </p>

        <p>
            Capacity:
            <input type="number"
                   name="capacity"
                   min="1"
                   value="{{ old('capacity') }}">
        </p>

        <p>
            Lecturer ID:
            <input type="number"
                   name="lecturer_id"
                   value="{{ old('lecturer_id') }}">
        </p>

        <p>
            Status:
            <select name="status">
                <option value="Active">Active</option>
                <option value="Cancelled">Cancelled</option>
            </select>
        </p>

        <p>
            <button type="submit">Create Class</button>
        </p>

    </form>

    <p>
        <a href="{{ route('classes.index') }}">Back to Class Management</a>
    </p>

</body>
</html>