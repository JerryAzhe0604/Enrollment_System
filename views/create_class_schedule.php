<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Create Class Schedule</title>
</head>

<body>

<h2>Create Class Schedule</h2>

<form action="" method="POST">

    <p>
        Class ID:
        <input type="number" name="class_id" required />
    </p>

    <p>
        Day:
        <select name="day">
            <option value="Monday">Monday</option>
            <option value="Tuesday">Tuesday</option>
            <option value="Wednesday">Wednesday</option>
            <option value="Thursday">Thursday</option>
            <option value="Friday">Friday</option>
            <option value="Saturday">Saturday</option>
            <option value="Sunday">Sunday</option>
        </select>
    </p>

    <p>
        Start Date & Time:
        <input type="datetime-local" name="startdate_time" required />
    </p>

    <p>
        End Date & Time:
        <input type="datetime-local" name="enddate_time" required />
    </p>

    <p>
        Classroom:
        <input type="text" name="classroom" required />
    </p>

    <p>
        Status:
        <select name="status">
            <option value="Active">Active</option>
            <option value="Cancelled">Cancelled</option>
        </select>
    </p>

    <p>
        <input type="submit" name="submit" value="Create Schedule" />
        <input type="reset" value="Reset" />
    </p>

</form>

</body>
</html>