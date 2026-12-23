<?php
require_once __DIR__ . "/db.php";

class ManagerModel {
    private $conn;

    public function __construct() {
        $db = new DBConnection();
        $this->conn = $db->openConnection();
    }

    public function __destruct() {
        if ($this->conn) {
            $this->conn->close();
        }
    }

    // --- ROOM QUERIES ---

    public function getRooms($search = "", $status = "All") {
        $hasSearch = ($search != "");
        $hasStatus = ($status != "All" && $status != "");

        if ($hasSearch && $hasStatus) {
            $sql = "SELECT * FROM rooms WHERE room_number LIKE ? AND status = ? ORDER BY room_number ASC";
            $stmt = $this->conn->prepare($sql);
            $like = "%" . $search . "%";
            $stmt->bind_param("ss", $like, $status);
        } elseif ($hasSearch) {
            $sql = "SELECT * FROM rooms WHERE room_number LIKE ? ORDER BY room_number ASC";
            $stmt = $this->conn->prepare($sql);
            $like = "%" . $search . "%";
            $stmt->bind_param("s", $like);
        } elseif ($hasStatus) {
            $sql = "SELECT * FROM rooms WHERE status = ? ORDER BY room_number ASC";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("s", $status);
        } else {
            $sql = "SELECT * FROM rooms ORDER BY room_number ASC";
            $stmt = $this->conn->prepare($sql);
        }

        $stmt->execute();
        $result = $stmt->get_result();
        $list = [];
        while ($row = $result->fetch_assoc()) {
            $list[] = $row;
        }
        $stmt->close();
        return $list;
    }

    public function getRoomById($id) {
        $sql = "SELECT * FROM rooms WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row;
    }

    public function roomNumberExists($roomNumber, $excludeId = 0) {
        $sql = "SELECT id FROM rooms WHERE room_number = ? AND id != ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("si", $roomNumber, $excludeId);
        $stmt->execute();
        $stmt->store_result();
        $exists = $stmt->num_rows > 0;
        $stmt->close();
        return $exists;
    }

    public function addRoom($roomNumber, $roomType, $floor, $price, $status, $managerId) {
        $sql = "INSERT INTO rooms (room_number, room_type, floor, price, status, manager_id)
                VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ssidsi", $roomNumber, $roomType, $floor, $price, $status, $managerId);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function updateRoom($id, $newNumber, $roomType, $floor, $price, $status) {
        $sql = "UPDATE rooms
                SET room_number = ?, room_type = ?, floor = ?, price = ?, status = ?
                WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ssidsi", $newNumber, $roomType, $floor, $price, $status, $id);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function deleteRoom($id) {
        $sql = "DELETE FROM rooms WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    // --- TASK QUERIES ---

    public function getTasks($status = "All") {
        if ($status != "All" && $status != "") {
            $sql = "SELECT * FROM housekeeping_tasks WHERE status = ? ORDER BY id DESC";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("s", $status);
        } else {
            $sql = "SELECT * FROM housekeeping_tasks ORDER BY id DESC";
            $stmt = $this->conn->prepare($sql);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        $list = [];
        while ($row = $result->fetch_assoc()) {
            $list[] = $row;
        }
        $stmt->close();
        return $list;
    }

    public function getTaskById($id) {
        $sql = "SELECT * FROM housekeeping_tasks WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row;
    }

    public function hasPendingTasks($roomNumber) {
        $sql = "SELECT id FROM housekeeping_tasks WHERE room_number = ? AND status = 'Pending'";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $roomNumber);
        $stmt->execute();
        $stmt->store_result();
        $hasPending = $stmt->num_rows > 0;
        $stmt->close();
        return $hasPending;
    }

    public function addTask($roomNumber, $taskText, $assignedTo, $status) {
        $sql = "INSERT INTO housekeeping_tasks (room_number, task_text, assigned_to, status)
                VALUES (?, ?, ?, ?)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ssss", $roomNumber, $taskText, $assignedTo, $status);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function updateTask($id, $roomNumber, $taskText, $assignedTo, $status) {
        $sql = "UPDATE housekeeping_tasks
                SET room_number = ?, task_text = ?, assigned_to = ?, status = ?
                WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ssssi", $roomNumber, $taskText, $assignedTo, $status, $id);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function deleteTask($id) {
        $sql = "DELETE FROM housekeeping_tasks WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function markTaskDone($id) {
        $task = $this->getTaskById($id);
        if (!$task) {
            return "";
        }

        $sql = "UPDATE housekeeping_tasks SET status = 'Done' WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();

        $roomNumber = $task["room_number"];
        $msg = "Task marked as done.";

        $roomSql = "SELECT status FROM rooms WHERE room_number = ?";
        $roomStmt = $this->conn->prepare($roomSql);
        $roomStmt->bind_param("s", $roomNumber);
        $roomStmt->execute();
        $room = $roomStmt->get_result()->fetch_assoc();
        $roomStmt->close();

        if ($room && $room["status"] == "Maintenance" && !$this->hasPendingTasks($roomNumber)) {
            $upSql = "UPDATE rooms SET status = 'Available' WHERE room_number = ?";
            $upStmt = $this->conn->prepare($upSql);
            $upStmt->bind_param("s", $roomNumber);
            $upStmt->execute();
            $upStmt->close();
            $msg = "Task done. Room " . $roomNumber . " is Available again.";
        }
        return $msg;
    }
}
?>