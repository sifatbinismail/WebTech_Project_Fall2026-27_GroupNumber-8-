<?php
require_once __DIR__ . "/ManagerModel.php";

// Room query gulo ManagerModel theke ashbe, ekhane shudhu account er query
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

    // Newest account age ashbe
    public function getAccounts() {
        $sql = "SELECT id, first_name, last_name, email, birthday, phone, role
                FROM users ORDER BY id DESC";
        $result = $this->conn->query($sql);
        $list = [];
        while ($row = $result->fetch_assoc()) {
            $list[] = $row;
        }
        return $list;
    }

    // Admin account delete kora jabe na
    public function deleteAccount($id) {
        $stmt = $this->conn->prepare("DELETE FROM users WHERE id = ? AND role != 'admin'");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $deleted = $stmt->affected_rows > 0;
        $stmt->close();
        return $deleted;
    }
}
?>