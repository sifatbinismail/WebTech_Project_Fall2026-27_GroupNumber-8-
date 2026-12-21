<?php
class DBConnection {
    private $server = "localhost";
    private $dbUser = "root";
    private $dbPass = "";
    private $dbName = "hotel_system_db";

    public function openConnection() {
        $conn = new mysqli($this->server, $this->dbUser, $this->dbPass, $this->dbName);
        if ($conn->connect_error) {
            die("Connection failed: " . $conn->connect_error);
        }
        $conn->set_charset("utf8mb4");
        return $conn;
    }
}
?>