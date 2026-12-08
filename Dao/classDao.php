<?php

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/ClassModel.php';

class classDao {

    private $conn;

    // constructor
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    // create class
    public function create($class) {

        $sql = "INSERT INTO classes
                (class_name, section, capacity, lecturer_id, status)
                VALUES
                (:class_name, :section, :capacity, :lecturer_id, :status)";

        $stmt = $this->conn->prepare($sql);

        $class_name = $class->getClassName();
        $section = $class->getSection();
        $capacity = $class->getCapacity();
        $lecturer_id = $class->getLecturerId();
        $status = $class->getStatus();

        $stmt->bindParam(":class_name", $class_name);
        $stmt->bindParam(":section", $section);
        $stmt->bindParam(":capacity", $capacity);
        $stmt->bindParam(":lecturer_id", $lecturer_id);
        $stmt->bindParam(":status", $status);

        return $stmt->execute();
    }

    // get all classes
    public function getAll() {

        $sql = "SELECT * FROM classes";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // get class by ID
    public function getById($class_id) {

        $sql = "SELECT * FROM classes
                WHERE class_id = :class_id";

        $stmt = $this->conn->prepare($sql);

        $stmt->bindParam(":class_id", $class_id);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // update class
    public function update($class) {

        $sql = "UPDATE classes
                SET class_name = :class_name,
                    section = :section,
                    capacity = :capacity,
                    lecturer_id = :lecturer_id,
                    status = :status
                WHERE class_id = :class_id";

        $stmt = $this->conn->prepare($sql);

        $class_id = $class->class_id;
        $class_name = $class->getClassName();
        $section = $class->getSection();
        $capacity = $class->getCapacity();
        $lecturer_id = $class->getLecturerId();
        $status = $class->getStatus();

        $stmt->bindParam(":class_id", $class_id);
        $stmt->bindParam(":class_name", $class_name);
        $stmt->bindParam(":section", $section);
        $stmt->bindParam(":capacity", $capacity);
        $stmt->bindParam(":lecturer_id", $lecturer_id);
        $stmt->bindParam(":status", $status);

        return $stmt->execute();
    }

    // delete class
    public function delete($class_id) {

        $sql = "DELETE FROM classes
                WHERE class_id = :class_id";

        $stmt = $this->conn->prepare($sql);

        $stmt->bindParam(":class_id", $class_id);

        return $stmt->execute();
    }
}

?>