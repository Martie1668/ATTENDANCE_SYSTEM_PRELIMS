
<?php
class Course {
    private $id;
    private $courseCode;
    private $courseName;
    private $description;
    private $createdBy;
    private $createdAt;
    private $updatedAt;
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function getId() { return $this->id; }
    public function getCourseCode() { return $this->courseCode; }
    public function getCourseName() { return $this->courseName; }
    public function getDescription() { return $this->description; }
    public function getCreatedBy() { return $this->createdBy; }
    public function getCreatedAt() { return $this->createdAt; }
    public function getUpdatedAt() { return $this->updatedAt; }

    public function setCourseCode($courseCode) { $this->courseCode = $courseCode; }
    public function setCourseName($courseName) { $this->courseName = $courseName; }
    public function setDescription($description) { $this->description = $description; }
    public function setCreatedBy($createdBy) { $this->createdBy = $createdBy; }

    public function loadById($id) {
        $query = "SELECT * FROM courses WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();

        if($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $this->id = $row['id'];
            $this->courseCode = $row['course_code'];
            $this->courseName = $row['course_name'];
            $this->description = $row['description'];
            $this->createdBy = $row['created_by'];
            $this->createdAt = $row['created_at'];
            $this->updatedAt = $row['updated_at'];
            return true;
        }
        return false;
    }

    public function courseCodeExists($courseCode, $excludeId = null) {
        $query = "SELECT id FROM courses WHERE course_code = :course_code";
        $params = [':course_code' => $courseCode];

        if($excludeId !== null) {
            $query .= " AND id != :exclude_id";
            $params[':exclude_id'] = $excludeId;
        }

        $stmt = $this->db->prepare($query);
        foreach($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    public function getAllCourses() {
        $query = "SELECT c.*, u.first_name, u.last_name 
                  FROM courses c 
                  JOIN users u ON c.created_by = u.id 
                  ORDER BY c.course_name";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getCoursesForSelection() {
        $query = "SELECT id, course_code, course_name FROM courses ORDER BY course_name";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
