<?php
require_once __DIR__ . "/db.php";
require_once __DIR__ . "/ManagerModel.php";

class AdminModel {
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

    // --- ACCOUNT QUERIES ---

    public function getAccounts() {
        $sql = "SELECT id, first_name, last_name, email, birthday, phone, role
                FROM users ORDER BY id DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        $result = $stmt->get_result();
        $list = [];
        while ($row = $result->fetch_assoc()) {
            $list[] = $row;
        }
        $stmt->close();
        return $list;
    }

    public function deleteAccount($id) {
        $sql = "DELETE FROM users WHERE id = ? AND role != 'admin'";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $deleted = $stmt->affected_rows > 0;
        $stmt->close();
        return $deleted;
    }
}
?>