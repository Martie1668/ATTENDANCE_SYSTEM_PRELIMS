<?php
class Attendance {
    private $id;
    private $studentId;
    private $attendanceDate;
    private $timeIn;
    private $timeOut;
    private $status;
    private $notes;
    private $createdAt;
    private $updatedAt;
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function getId() { return $this->id; }
    public function getStudentId() { return $this->studentId; }
    public function getAttendanceDate() { return $this->attendanceDate; }
    public function getTimeIn() { return $this->timeIn; }
    public function getTimeOut() { return $this->timeOut; }
    public function getStatus() { return $this->status; }
    public function getNotes() { return $this->notes; }
    public function getCreatedAt() { return $this->createdAt; }
    public function getUpdatedAt() { return $this->updatedAt; }

    public function setStudentId($studentId) { $this->studentId = $studentId; }
    public function setAttendanceDate($attendanceDate) { $this->attendanceDate = $attendanceDate; }
    public function setTimeIn($timeIn) { $this->timeIn = $timeIn; }
    public function setTimeOut($timeOut) { $this->timeOut = $timeOut; }
    public function setStatus($status) { $this->status = $status; }
    public function setNotes($notes) { $this->notes = $notes; }

    public function hasAttendedToday($studentId, $date) {
        $query = "SELECT id FROM attendance WHERE student_id = :student_id AND attendance_date = :date";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':student_id', $studentId);
        $stmt->bindParam(':date', $date);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    public function getAttendanceByStudentAndDateRange($studentId, $dateFrom = null, $dateTo = null) {
        $query = "SELECT a.*, s.student_number, s.year_level, u.first_name, u.last_name, c.course_name, c.course_code 
                  FROM attendance a 
                  JOIN students s ON a.student_id = s.id 
                  JOIN users u ON s.user_id = u.id 
                  JOIN courses c ON s.course_id = c.id 
                  WHERE a.student_id = :student_id";
        
        $params = [':student_id' => $studentId];

        if($dateFrom !== null) {
            $query .= " AND a.attendance_date >= :date_from";
            $params[':date_from'] = $dateFrom;
        }

        if($dateTo !== null) {
            $query .= " AND a.attendance_date <= :date_to";
            $params[':date_to'] = $dateTo;
        }

        $query .= " ORDER BY a.attendance_date DESC, a.time_in DESC";

        $stmt = $this->db->prepare($query);
        foreach($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAttendanceStatsForStudent($studentId, $dateFrom = null, $dateTo = null) {
        $query = "SELECT 
                    COUNT(*) as total_days,
                    SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_days,
                    SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_days,
                    SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_days
                  FROM attendance 
                  WHERE student_id = :student_id";
        
        $params = [':student_id' => $studentId];

        if($dateFrom !== null) {
            $query .= " AND attendance_date >= :date_from";
            $params[':date_from'] = $dateFrom;
        }

        if($dateTo !== null) {
            $query .= " AND attendance_date <= :date_to";
            $params[':date_to'] = $dateTo;
        }

        $stmt = $this->db->prepare($query);
        foreach($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getAllAttendanceWithFilters($courseId = null, $yearLevel = null, $dateFrom = null, $dateTo = null, $status = null) {
        $query = "SELECT a.*, s.student_number, s.year_level, u.first_name, u.last_name, c.course_name, c.course_code 
                  FROM attendance a 
                  JOIN students s ON a.student_id = s.id 
                  JOIN users u ON s.user_id = u.id 
                  JOIN courses c ON s.course_id = c.id 
                  WHERE 1=1";
        
        $params = [];

        if($courseId !== null) {
            $query .= " AND s.course_id = :course_id";
            $params[':course_id'] = $courseId;
        }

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

        if($status !== null) {
            $query .= " AND a.status = :status";
            $params[':status'] = $status;
        }

        $query .= " ORDER BY a.attendance_date DESC, c.course_name, s.year_level, u.last_name, u.first_name";

        $stmt = $this->db->prepare($query);
        foreach($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>