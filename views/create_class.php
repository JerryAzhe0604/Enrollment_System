<!DOCTYPE html>
<?php
require_once __DIR__ . '/../controllers/ClassController.php';

$controller = new ClassController();
$controller->create();

?>
<html>
<head>
    <meta charset="UTF-8">
    <title>Create Class</title>
</head>

<body>

<h2>Create Class</h2>

<form action="" method="POST">

    <p>
        Class Name:
        <input type="text" name="class_name" required />
    </p>

    <p>
        Section:
        <input type="text" name="section" required />
    </p>

    <p>
        Capacity:
        <input type="number" name="capacity" min="1" required />
    </p>

    <p>
        Lecturer ID:
        <input type="number" name="lecturer_id" required />
    </p>

    <p>
        Status:
        <select name="status">
            <option value="Active">Active</option>
            <option value="Cancelled">Cancelled</option>
        </select>
    </p>

    <p>
        <input type="submit" name="submit" value="Create Class" />
        <input type="reset" value="Reset" />
    </p>

</form>

</body>
</html>