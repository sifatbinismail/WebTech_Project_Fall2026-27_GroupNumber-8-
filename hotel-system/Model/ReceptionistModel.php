<?php
require_once __DIR__ . "/db.php";

class ReceptionistModel {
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

    private function rows($sql, $types = "", $params = []) {
        $stmt = $this->conn->prepare($sql);
        if ($types != "") {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        $list = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $list;
    }

    private function run($sql, $types = "", $params = []) {
        $stmt = $this->conn->prepare($sql);
        if ($types != "") {
            $stmt->bind_param($types, ...$params);
        }
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    private function fixReservation($r) {
        $r["id"] = (int)$r["id"];
        $r["rate"] = ($r["rate"] === null) ? null : (float)$r["rate"];
        $r["total"] = ($r["total"] === null) ? null : (float)$r["total"];
        return $r;
    }

    private $resColumns = "id, guest_name AS guest, phone, room_number AS room, check_in AS checkIn, check_out AS checkOut, status, rate, total";

    public function getRooms() {
        $list = $this->rows("SELECT room_number AS number, room_type AS type, price, status FROM rooms ORDER BY room_number");
        foreach ($list as $i => $r) {
            $list[$i]["price"] = (float)$r["price"];
        }
        return $list;
    }

    public function getRoom($number) {
        $list = $this->rows("SELECT room_number AS number, room_type AS type, price, status FROM rooms WHERE room_number = ?", "s", [$number]);
        return $list[0] ?? null;
    }

    public function getReservations() {
        $list = $this->rows("SELECT " . $this->resColumns . " FROM reservations ORDER BY id");
        foreach ($list as $i => $r) {
            $list[$i] = $this->fixReservation($r);
        }
        return $list;
    }

    public function getReservation($id) {
        $list = $this->rows("SELECT " . $this->resColumns . " FROM reservations WHERE id = ?", "i", [$id]);
        return $list ? $this->fixReservation($list[0]) : null;
    }

    public function getLog() {
        return $this->rows("SELECT message AS text, DATE_FORMAT(created_at, '%Y-%m-%d %H:%i') AS time FROM desk_log ORDER BY id DESC LIMIT 50");
    }

    public function addLog($text) {
        return $this->run("INSERT INTO desk_log (message) VALUES (?)", "s", [$text]);
    }

    public function findConflict($room, $in, $out, $ignoreId) {
       
        $list = $this->rows(
            "SELECT check_in AS checkIn, check_out AS checkOut FROM reservations
             WHERE room_number = ? AND id <> ? AND status IN ('Reserved','Checked-in')
               AND check_in < ? AND check_out > ? LIMIT 1",
            "siss", [$room, $ignoreId, $out, $in]);
        if ($list) {
            return $list[0];
        }

    
         $guestList = $this->rows(
            "SELECT check_in AS checkIn, check_out AS checkOut FROM bookings
             WHERE room_number = ? AND check_in < ? AND check_out > ? LIMIT 1",
            "sss",
            [$room, $out, $in]
        );
        return $guestList[0] ?? null;
             
            
        
    }

    
    public function guestInRoom($room, $ignoreId) {
        $list = $this->rows("SELECT guest_name FROM reservations WHERE room_number = ? AND id <> ? AND status = 'Checked-in' LIMIT 1", "si", [$room, $ignoreId]);
        return $list ? $list[0]["guest_name"] : null;
    }

    public function addReservation($guest, $phone, $room, $in, $out, $status) {
        return $this->run("INSERT INTO reservations (guest_name, phone, room_number, check_in, check_out, status) VALUES (?,?,?,?,?,?)",
            "ssssss", [$guest, $phone, $room, $in, $out, $status]);
    }

    public function updateReservation($id, $guest, $phone, $room, $in, $out, $status) {
        return $this->run("UPDATE reservations SET guest_name=?, phone=?, room_number=?, check_in=?, check_out=?, status=? WHERE id=?",
            "ssssssi", [$guest, $phone, $room, $in, $out, $status, $id]);
    }

    public function cancelReservation($id) {
        return $this->run("UPDATE reservations SET status='Cancelled' WHERE id=? AND status='Reserved'", "i", [$id]);
    }

    public function deleteReservation($id) {
        return $this->run("DELETE FROM reservations WHERE id=? AND status <> 'Checked-in'", "i", [$id]);
    }

    public function checkIn($id, $room) {
        $this->run("UPDATE reservations SET status='Checked-in' WHERE id=?", "i", [$id]);
        $this->run("UPDATE rooms SET status='Occupied' WHERE room_number=? AND status <> 'Maintenance'", "s", [$room]);
    }

    public function checkOut($id, $room, $rate, $total) {
        $this->run("UPDATE reservations SET status='Checked-out', rate=?, total=? WHERE id=?", "ddi", [$rate, $total, $id]);
        $this->run("UPDATE rooms SET status='Available' WHERE room_number=? AND status='Occupied'", "s", [$room]);
    }
}
?>