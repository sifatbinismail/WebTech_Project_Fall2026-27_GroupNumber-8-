<?php
require_once __DIR__ . "/db.php";

// Shudhu Available room gulo ana
function getRooms($conn) {
    $sql = "SELECT * FROM rooms WHERE status = 'Available'";
    return $conn->query($sql);
}

// id diye ekta room khuje ber kora
function getRoom($conn, $id) {
    $stmt = $conn->prepare("SELECT * FROM rooms WHERE id = ? AND status = 'Available'");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

// Oi date e room ta age theke booked kina
function isBooked($conn, $roomNumber, $checkIn, $checkOut) {
    $stmt = $conn->prepare("SELECT * FROM bookings WHERE room_number = ? AND check_in < ? AND check_out > ?");
    $stmt->bind_param("sss", $roomNumber, $checkOut, $checkIn);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->num_rows > 0;
}

// Notun booking save
function addBooking($conn, $guestId, $roomNumber, $roomType, $checkIn, $checkOut) {
    $stmt = $conn->prepare("INSERT INTO bookings (guest_id, room_number, room_type, check_in, check_out) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issss", $guestId, $roomNumber, $roomType, $checkIn, $checkOut);
    $stmt->execute();
}

// Ei guest er booking gulo
function getBookings($conn, $guestId) {
    $stmt = $conn->prepare("SELECT * FROM bookings WHERE guest_id = ?");
    $stmt->bind_param("i", $guestId);
    $stmt->execute();
    return $stmt->get_result();
}

// Feedback save
function addFeedback($conn, $guestId, $message) {
    $stmt = $conn->prepare("INSERT INTO feedback (guest_id, message) VALUES (?, ?)");
    $stmt->bind_param("is", $guestId, $message);
    $stmt->execute();
}
?>
