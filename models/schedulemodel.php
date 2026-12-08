<?php

class schedulemodel {

    // data fields
    private $schedule_id;
    private $class_id;
    private $day;
    private $startdate_time;
    private $enddate_time;
    private $classroom;
    private $status;

    // constructor
    public function __construct(
        $class_id,
        $day,
        $startdate_time,
        $enddate_time,
        $classroom,
        $status
    ) {
        $this->class_id = $class_id;
        $this->day = $day;
        $this->startdate_time = $startdate_time;
        $this->enddate_time = $enddate_time;
        $this->classroom = $classroom;
        $this->status = $status;
    }

    // getter and setter
    public function getClassId() {
        return $this->class_id;
    }

    public function setClassId($class_id) {
        $this->class_id = $class_id;
    }

    public function getDay() {
        return $this->day;
    }

    public function setDay($day) {
        $this->day = $day;
    }

    public function getStartDateTime() {
        return $this->startdate_time;
    }

    public function setStartDateTime($startdate_time) {
        $this->startdate_time = $startdate_time;
    }

    public function getEndDateTime() {
        return $this->enddate_time;
    }

    public function setEndDateTime($enddate_time) {
        $this->enddate_time = $enddate_time;
    }

    public function getClassroom() {
        return $this->classroom;
    }

    public function setClassroom($classroom) {
        $this->classroom = $classroom;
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
        return "Class ID: " . $this->class_id . "<br/>" .
               "Day: " . $this->day . "<br/>" .
               "Start Time: " . $this->startdate_time . "<br/>" .
               "End Time: " . $this->enddate_time . "<br/>" .
               "Classroom: " . $this->classroom . "<br/>" .
               "Status: " . $this->status . "<br/>";
    }
}

?>