<?php
session_start();
date_default_timezone_set("Asia/Dhaka");

// Guest login na thakle login page e pathai
if (!isset($_SESSION["user_role"]) || $_SESSION["user_role"] != "guest") {
    header("Location: GuestLogin.php");
    exit();
}

require_once __DIR__ . "/../Model/GuestModel.php";

$db = new DBConnection();
$conn = $db->openConnection();

$guestId = $_SESSION["user_id"];

// AJAX: Confirm Booking
if (isset($_POST["book"])) {
    $roomId = $_POST["room_id"];
    $checkIn = $_POST["check_in"];
    $checkOut = $_POST["check_out"];

    if ($roomId == "" || $checkIn == "" || $checkOut == "") {
        echo "Please fill all the fields.";
    } elseif ($checkIn < date("Y-m-d")) {
        echo "Check-in date cannot be in the past.";
    } elseif ($checkOut <= $checkIn) {
        echo "Check-out date must be after check-in date.";
    } else {
        $room = getRoom($conn, $roomId);

        if (!$room) {
            echo "This room is not available.";
        } elseif (isBooked($conn, $room["room_number"], $checkIn, $checkOut)) {
            echo "This room is already booked for those dates.";
        } else {
            addBooking($conn, $guestId, $room["room_number"], $room["room_type"], $checkIn, $checkOut);
            echo "Booking confirmed!";
        }
    }
    exit();
}

// AJAX: Feedback
if (isset($_POST["send_feedback"])) {
    $text = trim($_POST["feedback"]);

    if ($text == "") {
        echo "Please write something first.";
    } else {
        addFeedback($conn, $guestId, $text);
        echo "Thank you for your feedback!";
    }
    exit();
}

// AJAX: My Bookings table er row
if (isset($_POST["loadBookings"])) {
    $bookings = getBookings($conn, $guestId);

    while ($row = $bookings->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row["room_number"]) . "</td>";
        echo "<td>" . htmlspecialchars($row["room_type"]) . "</td>";
        echo "<td>" . $row["check_in"] . "</td>";
        echo "<td>" . $row["check_out"] . "</td>";
        echo "</tr>";
    }
    exit();
}

// Page e dekhanor jonno data
$rooms = getRooms($conn);
?>
