<?php
class ExcuseLetter {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function submit($studentId, $attendanceDate, $reason, $attachmentPath = null) {
        $query = "INSERT INTO excuse_letters (student_id, attendance_date, reason, attachment_path) 
                  VALUES (:student_id, :attendance_date, :reason, :attachment_path)
                  ON DUPLICATE KEY UPDATE reason = VALUES(reason), attachment_path = VALUES(attachment_path), status = 'pending', updated_at = CURRENT_TIMESTAMP";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':student_id', $studentId);
        $stmt->bindParam(':attendance_date', $attendanceDate);
        $stmt->bindParam(':reason', $reason);
        $stmt->bindParam(':attachment_path', $attachmentPath);
        return $stmt->execute();
    }

    public function listForStudent($studentId) {
        $query = "SELECT * FROM excuse_letters WHERE student_id = :student_id ORDER BY created_at DESC";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':student_id', $studentId);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function listPending($courseId = null, $yearLevel = null) {
        $query = "SELECT el.*, u.first_name, u.last_name, s.student_number, s.year_level, c.course_code, c.course_name
                  FROM excuse_letters el
                  JOIN students s ON el.student_id = s.id
                  JOIN users u ON s.user_id = u.id
                  JOIN courses c ON s.course_id = c.id
                  WHERE el.status = 'pending'";
        $params = [];
        if ($courseId !== null) {
            $query .= " AND s.course_id = :course_id";
            $params[':course_id'] = $courseId;
        }
        if ($yearLevel !== null) {
            $query .= " AND s.year_level = :year_level";
            $params[':year_level'] = $yearLevel;
        }
        $query .= " ORDER BY el.created_at DESC";
        $stmt = $this->db->prepare($query);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function approve($excuseId, $adminUserId) {
        $query = "UPDATE excuse_letters SET status = 'approved', reviewed_by = :admin_id, reviewed_at = CURRENT_TIMESTAMP WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':admin_id', $adminUserId);
        $stmt->bindParam(':id', $excuseId);
        return $stmt->execute();
    }

    public function reject($excuseId, $adminUserId) {
        $query = "UPDATE excuse_letters SET status = 'rejected', reviewed_by = :admin_id, reviewed_at = CURRENT_TIMESTAMP WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':admin_id', $adminUserId);
        $stmt->bindParam(':id', $excuseId);
        return $stmt->execute();
    }
}
?>

