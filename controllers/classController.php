<?php

require_once __DIR__ . '/../models/classmodel.php';
require_once __DIR__ . '/../dao/classDao.php';

class classController {

    private $classDAO;

    // constructor
    public function __construct() {
        $this->classDAO = new ClassDAO();
    }

    // create class
    public function create() {

        if (isset($_POST['submit'])) {

            $class_name = $_POST['class_name'];
            $section = $_POST['section'];
            $capacity = $_POST['capacity'];
            $lecturer_id = $_POST['lecturer_id'];
            $status = $_POST['status'];

            // validation
            if (empty($class_name) ||
                empty($section) ||
                empty($capacity) ||
                empty($lecturer_id) ||
                empty($status)) {

                echo "Please fill in all fields.";
                return;
            }

            if ($capacity <= 0) {
                echo "Capacity must be more than 0.";
                return;
            }

            // create ClassModel object
            $class = new ClassModel(
                $class_name,
                $section,
                $capacity,
                $lecturer_id,
                $status
            );

            // save into database
            if ($this->classDAO->create($class)) {
                echo "Class created successfully!";
            } else {
                echo "Unable to create class.";
            }
        }
    }
}

?>