<?php
require_once(__DIR__ . '/../database.php');

class ExcuseLetter extends Database {
    
    public function __construct() {
        parent::__construct('excuse_letters');
    }

    // Create a new excuse letter record
    public function createExcuseLetter($data) {
        return $this->create($data);
    }

    // Get excuse letter by attendance ID
    public function getByAttendanceId($attendance_id) {
        try {
            $sql = "SELECT * FROM {$this->table} WHERE attendance_id = :attendance_id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindParam(':attendance_id', $attendance_id);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            echo "Error getting excuse letter: " . $e->getMessage();
            return null;
        }
    }

    // Get all pending excuse letters with student and course info
    public function getPendingExcuses() {
        try {
            $sql = "SELECT el.*, s.first_name, s.last_name, s.student_id, c.course_name, a.date as absence_date
                    FROM {$this->table} el
                    JOIN students s ON el.student_id = s.student_id
                    JOIN attendance a ON el.attendance_id = a.id
                    JOIN courses c ON s.course_id = c.id
                    WHERE el.status = 'pending'
                    ORDER BY el.uploaded_at DESC";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            echo "Error getting pending excuses: " . $e->getMessage();
            return [];
        }
    }

    // Update the status of an excuse letter
    public function updateStatus($id, $status, $admin_notes = null) {
        $data = ['status' => $status];
        if ($admin_notes !== null) {
            $data['admin_notes'] = $admin_notes;
        }
        return $this->update($id, $data);
    }
}
?>