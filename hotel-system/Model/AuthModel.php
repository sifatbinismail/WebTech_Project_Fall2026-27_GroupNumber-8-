<?php
require_once __DIR__ . "/db.php";

class AuthModel {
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

    public function isEmailRegistered($email) {
        $sql = "SELECT id FROM users WHERE email = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();
        $found = $stmt->num_rows > 0;
        $stmt->close();
        return $found;
    }

    public function registerAccount($firstName, $lastName, $email, $birthday, $phone, $password, $role) {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $sql = "INSERT INTO users (first_name, last_name, email, birthday, phone, password, role)
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("sssssss", $firstName, $lastName, $email, $birthday, $phone, $hashed, $role);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function verifyLogin($email, $password, $role) {
        $sql = "SELECT id, first_name, last_name, email, password, role
                FROM users
                WHERE email = ? AND role = ?
                LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ss", $email, $role);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();

        if ($row && password_verify($password, $row["password"])) {
            return $row;
        }
        return null;
    }
}
?>