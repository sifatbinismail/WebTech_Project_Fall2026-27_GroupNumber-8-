<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set("Asia/Dhaka");
header("Content-Type: application/json; charset=UTF-8");
header("Cache-Control: no-store");
require_once __DIR__ . "/../Model/ReceptionistModel.php";

function reply($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data);
    exit();
}

set_exception_handler(function ($e) {
    reply(["ok" => false, "message" => "Server error. Please try again."], 500);
});

function fail($message, $errors = []) {
    reply(["ok" => false, "message" => $message, "errors" => $errors]);
}

function validDate($s) {
    $d = DateTime::createFromFormat("Y-m-d", $s);
    return $d && $d->format("Y-m-d") === $s;
}

function nightsBetween($in, $out) {
    return (int)(new DateTime($in))->diff(new DateTime($out))->days;
}

if (empty($_SESSION["logged_in"]) || ($_SESSION["user_role"] ?? "") !== "receptionist") {
    reply(["ok" => false, "message" => "Please login again."], 403);
}

$model = new ReceptionistModel();
$action = $_POST["action"] ?? ($_GET["action"] ?? "");

if ($_SERVER["REQUEST_METHOD"] === "GET") {
    if ($action !== "list") {
        reply(["ok" => false, "message" => "Unknown request."], 400);
    }
    reply([
        "ok" => true,
        "rooms" => $model->getRooms(),
        "reservations" => $model->getReservations(),
        "log" => $model->getLog()
    ]);
}

$sentToken = $_SERVER["HTTP_X_CSRF_TOKEN"] ?? "";
if (empty($_SESSION["csrf_receptionist"]) || !hash_equals($_SESSION["csrf_receptionist"], $sentToken)) {
    reply(["ok" => false, "message" => "Invalid request. Reload the page."], 403);
}

$id = (int)($_POST["id"] ?? 0);

if ($action === "save") {
    $guest = trim($_POST["guest"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $room = trim($_POST["room"] ?? "");
    $in = trim($_POST["checkIn"] ?? "");
    $out = trim($_POST["checkOut"] ?? "");
    $status = $_POST["status"] ?? "Reserved";
    $errors = [];

    if ($id > 0) {
        $old = $model->getReservation($id);
        if (!$old) {
            fail("Reservation not found.");
        }
        if ($old["status"] !== "Reserved" && $old["status"] !== "Cancelled") {
            fail("Only Reserved or Cancelled reservations can be edited.");
        }
    }
    if ($status !== "Reserved" && $status !== "Cancelled") {
        fail("Invalid status.");
    }

    if (!preg_match("/^[A-Za-z. ]{2,50}$/", $guest)) {
        $errors["guest"] = "Guest name must be 2-50 letters, spaces or dots.";
    }
    if (!preg_match("/^(\+88)?01[3-9][0-9]{8}$/", $phone)) {
        $errors["phone"] = "Enter a valid BD number (e.g. 01712345678).";
    }

    $datesOk = true;
    if (!validDate($in)) {
        $errors["checkIn"] = "Select a valid check-in date.";
        $datesOk = false;
    } elseif ($in < date("Y-m-d")) {
        $errors["checkIn"] = "Check-in date cannot be in the past.";
        $datesOk = false;
    }
    if (!validDate($out)) {
        $errors["checkOut"] = "Select a valid check-out date.";
        $datesOk = false;
    } elseif ($datesOk && $out <= $in) {
        $errors["checkOut"] = "Check-out must be after the check-in date.";
        $datesOk = false;
    } elseif ($datesOk && nightsBetween($in, $out) > 30) {
        $errors["checkOut"] = "Maximum stay is 30 nights.";
        $datesOk = false;
    }

    $roomRow = $model->getRoom($room);
    if (!$roomRow || $roomRow["status"] === "Maintenance") {
        $errors["room"] = "Select an available room.";
    } elseif ($datesOk && $status === "Reserved") {
        $c = $model->findConflict($room, $in, $out, $id);
        if ($c) {
            $errors["room"] = "Room " . $room . " is already booked from " . $c["checkIn"] . " to " . $c["checkOut"] . ".";
        }
    }

    if ($errors) {
        fail("Please fix the errors.", $errors);
    }

    if ($id == 0) {
        $model->addReservation($guest, $phone, $room, $in, $out, $status);
        reply(["ok" => true, "message" => "Reservation for " . $guest . " added (Room " . $room . ")."]);
    }
    $model->updateReservation($id, $guest, $phone, $room, $in, $out, $status);
    reply(["ok" => true, "message" => "Reservation of " . $guest . " updated."]);
}

$r = $model->getReservation($id);
if (!$r) {
    fail("Reservation not found.");
}

if ($action === "cancel") {
    if ($r["status"] !== "Reserved") {
        fail("Only a Reserved booking can be cancelled.");
    }
    $model->cancelReservation($id);
    reply(["ok" => true, "message" => "Reservation of " . $r["guest"] . " cancelled."]);
}

if ($action === "delete") {
    if ($r["status"] === "Checked-in") {
        fail($r["guest"] . " is checked in. Check the guest out before deleting.");
    }
    $model->deleteReservation($id);
    reply(["ok" => true, "message" => "Reservation of " . $r["guest"] . " deleted."]);
}

if ($action === "checkin") {
    if ($r["status"] !== "Reserved") {
        fail("Only a Reserved guest can be checked in.");
    }
    if ($r["checkIn"] > date("Y-m-d")) {
        fail("Too early. The check-in date of " . $r["guest"] . " is " . $r["checkIn"] . ".");
    }
    $other = $model->guestInRoom($r["room"], $id);
    if ($other) {
        fail("Room " . $r["room"] . " still has a guest (" . $other . "). Check that guest out first.");
    }
    $model->checkIn($id, $r["room"]);
    $model->addLog($r["guest"] . " checked in to room " . $r["room"]);
    reply(["ok" => true, "message" => $r["guest"] . " is checked in to room " . $r["room"] . "."]);
}

if ($action === "checkout") {
    if ($r["status"] !== "Checked-in") {
        fail("Only a checked-in guest can be checked out.");
    }
    $room = $model->getRoom($r["room"]);
    $rate = $room ? (float)$room["price"] : 0;
    $total = nightsBetween($r["checkIn"], $r["checkOut"]) * $rate;   // রাত × room-এর দাম
    $model->checkOut($id, $r["room"], $rate, $total);
    $model->addLog($r["guest"] . " checked out of room " . $r["room"]);
    reply(["ok" => true, "message" => $r["guest"] . " is checked out. The invoice is shown below."]);
}

reply(["ok" => false, "message" => "Unknown request."], 400);
?>