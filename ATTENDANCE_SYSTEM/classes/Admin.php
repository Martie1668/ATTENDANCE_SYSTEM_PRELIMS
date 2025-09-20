<?php
require_once 'User.php';

class Admin extends User {
    public function __construct($db) {
        parent::__construct($db);
        $this->role = 'admin';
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

    public function addCourse($courseCode, $courseName, $description = '') {
        $query = "INSERT INTO courses (course_code, course_name, description, created_by) 
                  VALUES (:course_code, :course_name, :description, :created_by)";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':course_code', $courseCode);
        $stmt->bindParam(':course_name', $courseName);
        $stmt->bindParam(':description', $description);
        $stmt->bindParam(':created_by', $this->id);

        return $stmt->execute();
    }

    public function updateCourse($courseId, $courseCode, $courseName, $description = '') {
        $query = "UPDATE courses 
                  SET course_code = :course_code, course_name = :course_name, description = :description 
                  WHERE id = :id";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':course_code', $courseCode);
        $stmt->bindParam(':course_name', $courseName);
        $stmt->bindParam(':description', $description);
        $stmt->bindParam(':id', $courseId);

        return $stmt->execute();
    }

    public function deleteCourse($courseId) {
        $query = "DELETE FROM courses WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $courseId);
        return $stmt->execute();
    }

    public function getCourseById($courseId) {
        $query = "SELECT * FROM courses WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':id', $courseId);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getAllStudents() {
        $query = "SELECT s.*, u.first_name, u.last_name, u.email, c.course_name, c.course_code 
                  FROM students s 
                  JOIN users u ON s.user_id = u.id 
                  JOIN courses c ON s.course_id = c.id 
                  ORDER BY c.course_name, s.year_level, u.last_name";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAttendanceByCourseAndYear($courseId, $yearLevel = null, $dateFrom = null, $dateTo = null) {
        $query = "SELECT a.*, s.student_number, s.year_level, u.first_name, u.last_name, c.course_name, c.course_code 
                  FROM attendance a 
                  JOIN students s ON a.student_id = s.id 
                  JOIN users u ON s.user_id = u.id 
                  JOIN courses c ON s.course_id = c.id 
                  WHERE s.course_id = :course_id";
        
        $params = [':course_id' => $courseId];

        if($yearLevel !== null) {
            $query .= " AND s.year_level = :year_level";
            $params[':year_level'] = $yearLevel;
        }

        if($dateFrom !== null) {
            $query .= " AND a.attendance_date >= :date_from";
            $params[':date_from'] = $dateFrom;
        }

        if($dateTo !== null) {
            $query .= " AND a.attendance_date <= :date_to";
            $params[':date_to'] = $dateTo;
        }

        $query .= " ORDER BY a.attendance_date DESC, u.last_name, u.first_name";

        $stmt = $this->db->prepare($query);
        foreach($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAttendanceStatsByCourseAndYear($courseId, $yearLevel = null) {
        $query = "SELECT 
                    s.year_level,
                    COUNT(DISTINCT s.id) as total_students,
                    COUNT(a.id) as total_attendance,
                    SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present_count,
                    SUM(CASE WHEN a.status = 'late' THEN 1 ELSE 0 END) as late_count,
                    SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) as absent_count
                  FROM students s 
                  LEFT JOIN attendance a ON s.id = a.student_id 
                  WHERE s.course_id = :course_id";
        
        $params = [':course_id' => $courseId];

        if($yearLevel !== null) {
            $query .= " AND s.year_level = :year_level";
            $params[':year_level'] = $yearLevel;
        }

        $query .= " GROUP BY s.year_level ORDER BY s.year_level";

        $stmt = $this->db->prepare($query);
        foreach($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>