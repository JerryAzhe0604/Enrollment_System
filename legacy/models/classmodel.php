<?php

class classmodel {

    // data fields
    private $class_id;
    private $class_name;
    private $section;
    private $capacity;
    private $lecturer_id;
    private $status;

    // constructor
    public function __construct($class_name, $section, $capacity, $lecturer_id, $status) {
        $this->class_name = $class_name;
        $this->section = $section;
        $this->capacity = $capacity;
        $this->lecturer_id = $lecturer_id;
        $this->status = $status;
    }

    // getter and setter
    public function getClassName() {
        return $this->class_name;
    }

    public function setClassName($class_name) {
        $this->class_name = $class_name;
    }

    public function getSection() {
        return $this->section;
    }

    public function setSection($section) {
        $this->section = $section;
    }

    public function getCapacity() {
        return $this->capacity;
    }

    public function setCapacity($capacity) {
        $this->capacity = $capacity;
    }

    public function getLecturerId() {
        return $this->lecturer_id;
    }

    public function setLecturerId($lecturer_id) {
        $this->lecturer_id = $lecturer_id;
    }

    public function getStatus() {
        return $this->status;
    }

    public function setStatus($status) {
        $this->status = $status;
    }

    // magic method
    public function __set($name, $value) {
        if (property_exists($this, $name)) {
            $this->$name = $value;
        }
    }

    public function __get($name) {
        if (property_exists($this, $name)) {
            return $this->$name;
        }
    }

    public function __toString() {
        return "Class Name: " . $this->class_name . "<br/>" .
               "Section: " . $this->section . "<br/>" .
               "Capacity: " . $this->capacity . "<br/>" .
               "Lecturer ID: " . $this->lecturer_id . "<br/>" .
               "Status: " . $this->status . "<br/>";
    }
}

?>