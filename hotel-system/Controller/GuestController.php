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
$section = "book";       // kon section dekhabe
$bookMessage = "";
$feedbackMessage = "";

// Confirm Booking button click korle
if (isset($_POST["book"])) {
    $roomId = $_POST["room_id"];
    $checkIn = $_POST["check_in"];
    $checkOut = $_POST["check_out"];

    if ($roomId == "" || $checkIn == "" || $checkOut == "") {
        $bookMessage = "Please fill all the fields.";
    } elseif ($checkIn < date("Y-m-d")) {
        $bookMessage = "Check-in date cannot be in the past.";
    } elseif ($checkOut <= $checkIn) {
        $bookMessage = "Check-out date must be after check-in date.";
    } else {
        $room = getRoom($conn, $roomId);

        if (!$room) {
            $bookMessage = "This room is not available.";
        } elseif (isBooked($conn, $room["room_number"], $checkIn, $checkOut)) {
            $bookMessage = "This room is already booked for those dates.";
        } else {
            addBooking($conn, $guestId, $room["room_number"], $room["room_type"], $checkIn, $checkOut);
            $bookMessage = "Booking confirmed!";
        }
    }
}

// Feedback Submit button click korle
if (isset($_POST["send_feedback"])) {
    $section = "feedback";
    $text = trim($_POST["feedback"]);

    if ($text == "") {
        $feedbackMessage = "Please write something first.";
    } else {
        addFeedback($conn, $guestId, $text);
        $feedbackMessage = "Thank you for your feedback!";
    }
}

// Page e dekhanor jonno data
$rooms = getRooms($conn);
$bookings = getBookings($conn, $guestId);
?>
