
<?php
require_once 'User.php';

class Student extends User {
    private $studentId;
    private $courseId;
    private $yearLevel;
    private $studentNumber;

    public function __construct($db) {
        parent::__construct($db);
        $this->role = 'student';
    }

    public function getStudentId() { return $this->studentId; }
    public function getCourseId() { return $this->courseId; }
    public function getYearLevel() { return $this->yearLevel; }
    public function getStudentNumber() { return $this->studentNumber; }

    public function setCourseId($courseId) { $this->courseId = $courseId; }
    public function setYearLevel($yearLevel) { $this->yearLevel = $yearLevel; }
    public function setStudentNumber($studentNumber) { $this->studentNumber = $studentNumber; }

    public function register() {
        if(parent::register()) {
            $this->id = $this->db->lastInsertId();
            
            $query = "INSERT INTO students (user_id, course_id, year_level, student_number) 
                      VALUES (:user_id, :course_id, :year_level, :student_number)";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':user_id', $this->id);
            $stmt->bindParam(':course_id', $this->courseId);
            $stmt->bindParam(':year_level', $this->yearLevel);
            $stmt->bindParam(':student_number', $this->studentNumber);

            if($stmt->execute()) {
                $this->studentId = $this->db->lastInsertId();
                return true;
            }
        }
        return false;
    }

    public function loadByUserId($userId) {
        $query = "SELECT u.*, s.id as student_id, s.course_id, s.year_level, s.student_number 
                  FROM users u 
                  JOIN students s ON u.id = s.user_id 
                  WHERE u.id = :user_id";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->execute();

        if($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $this->id = $row['id'];
            $this->username = $row['username'];
            $this->email = $row['email'];
            $this->firstName = $row['first_name'];
            $this->lastName = $row['last_name'];
            $this->role = $row['role'];
            $this->studentId = $row['student_id'];
            $this->courseId = $row['course_id'];
            $this->yearLevel = $row['year_level'];
            $this->studentNumber = $row['student_number'];
            $this->createdAt = $row['created_at'];
            $this->updatedAt = $row['updated_at'];
            return true;
        }
        return false;
    }

    public function fileAttendance() {
        date_default_timezone_set('Asia/Manila');
        
        $today = date('Y-m-d');
        $currentTime = date('H:i:s');
        
        $checkQuery = "SELECT id FROM attendance WHERE student_id = :student_id AND attendance_date = :date";
        $checkStmt = $this->db->prepare($checkQuery);
        $checkStmt->bindParam(':student_id', $this->studentId);
        $checkStmt->bindParam(':date', $today);
        $checkStmt->execute();

        if($checkStmt->rowCount() > 0) {
            return false;
        }

        $status = ($currentTime > '08:00:00') ? 'late' : 'present';

        $query = "INSERT INTO attendance (student_id, attendance_date, time_in, status) 
                  VALUES (:student_id, :date, :time_in, :status)";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':student_id', $this->studentId);
        $stmt->bindParam(':date', $today);
        $stmt->bindParam(':time_in', $currentTime);
        $stmt->bindParam(':status', $status);

        return $stmt->execute();
    }

    public function getAttendanceHistory($limit = 30) {
        $query = "SELECT a.*, c.course_name, c.course_code 
                  FROM attendance a 
                  JOIN students s ON a.student_id = s.id 
                  JOIN courses c ON s.course_id = c.id 
                  WHERE a.student_id = :student_id 
                  ORDER BY a.attendance_date DESC, a.time_in DESC 
                  LIMIT :limit";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':student_id', $this->studentId);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAttendanceStats() {
        $query = "SELECT 
                    COUNT(*) as total_days,
                    SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_days,
                    SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_days,
                    SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_days
                  FROM attendance 
                  WHERE student_id = :student_id";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':student_id', $this->studentId);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>
