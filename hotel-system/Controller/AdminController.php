<?php
require_once __DIR__ . "/../Model/AdminModel.php";

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION["logged_in"]) || ($_SESSION["user_role"] ?? "") != "admin") {
    header("Location: AdminLogin.php");
    exit();
}

function validateRoomNumber($number)
{
    if ($number == "") {
        return "Enter the room number.";
    }
    if (!preg_match("/^[0-9]{3,4}$/", $number)) {
        return "Room number must be 3 or 4 digits.";
    }
    return "";
}

function validateRoomFloor($floor)
{
    if ($floor == "") {
        return "Enter the floor.";
    }
    if (filter_var($floor, FILTER_VALIDATE_INT) === false) {
        return "Floor must be a whole number.";
    }
    if ($floor < 1 || $floor > 20) {
        return "Floor must be between 1 and 20.";
    }
    return "";
}

$adminModel = new AdminModel();
$managerModel = new ManagerModel();

$roomTypes = [
    "Standard" => 50,
    "Deluxe"   => 90,
    "Suite"    => 150
];
$validRoomStatuses = ["Available", "Occupied", "Maintenance"];
$validSections = ["dashboard", "accounts", "rooms", "reservations", "frontdesk", "feedback"];

$activeSection = $_GET["section"] ?? "dashboard";
if (!in_array($activeSection, $validSections)) {
    $activeSection = "dashboard";
}

$editRoomId = 0;
$roomType = "Standard";
$roomStatus = "Available";
$roomNumber = $roomFloor = $roomError = $roomMsg = $accountMsg = "";

if (isset($_GET["edit_room"])) {
    $foundRoom = $managerModel->getRoomById((int)$_GET["edit_room"]);
    if ($foundRoom) {
        $activeSection = "rooms";
        $editRoomId = (int)$foundRoom["id"];
        $roomNumber = $foundRoom["room_number"];
        $roomType = $foundRoom["room_type"];
        $roomFloor = $foundRoom["floor"];
        $roomStatus = $foundRoom["status"];
    }
}

if (($_SERVER["REQUEST_METHOD"] ?? "") == "POST") {
    $action = $_POST["form_action"] ?? "";

    if ($action == "save_room") {
        $activeSection = "rooms";
        $editRoomId = (int)($_POST["edit_room_id"] ?? 0);
        $roomNumber = trim($_POST["room_number"] ?? "");
        $roomType = trim($_POST["room_type"] ?? "");
        $roomFloor = trim($_POST["room_floor"] ?? "");
        $roomStatus = trim($_POST["room_status"] ?? "");

        $roomError = validateRoomNumber($roomNumber);
        if ($roomError == "" && $managerModel->roomNumberExists($roomNumber, $editRoomId)) {
            $roomError = "This room number already exists.";
        }
        if ($roomError == "" && !array_key_exists($roomType, $roomTypes)) {
            $roomError = "Select a valid room type.";
        }
        if ($roomError == "") {
            $roomError = validateRoomFloor($roomFloor);
        }
        if ($roomError == "" && !in_array($roomStatus, $validRoomStatuses)) {
            $roomError = "Select a valid room status.";
        }

        if ($roomError == "") {
            $price = $roomTypes[$roomType];
            $floorNum = (int)$roomFloor;

            if ($editRoomId == 0) {
                $managerModel->addRoom($roomNumber, $roomType, $floorNum, $price, $roomStatus);
                $roomMsg = "Room " . $roomNumber . " added.";
            } else {
                $existing = $managerModel->getRoomById($editRoomId);
                $oldNumber = $existing ? $existing["room_number"] : $roomNumber;
                $managerModel->updateRoom($editRoomId, $roomNumber, $oldNumber, $roomType, $floorNum, $price, $roomStatus);
                $roomMsg = "Room " . $roomNumber . " updated.";
            }

            $editRoomId = 0;
            $roomType = "Standard";
            $roomStatus = "Available";
            $roomNumber = $roomFloor = "";
        }
    }

    if ($action == "delete_room") {
        $activeSection = "rooms";
        $rid = (int)($_POST["room_id"] ?? 0);
        $room = $managerModel->getRoomById($rid);

        if ($room) {
            if ($room["status"] == "Occupied") {
                $roomError = "Room " . $room["room_number"] . " is occupied. Change its status before deleting.";
            } elseif ($managerModel->hasPendingTasks($room["room_number"])) {
                $roomError = "Room " . $room["room_number"] . " has pending tasks. Finish or delete the tasks first.";
            } else {
                $managerModel->deleteRoomAndTasks($rid, $room["room_number"]);
                $roomMsg = "Room " . $room["room_number"] . " deleted.";
            }
        }
    }

    if ($action == "delete_account") {
        $activeSection = "accounts";
        $id = (int)($_POST["account_id"] ?? 0);
        $accountMsg = $adminModel->deleteAccount($id) ? "Account deleted." : "This account cannot be deleted.";
    }
}

$allAccounts = $adminModel->getAccounts();
$allRooms = $managerModel->getRooms("", "All");
?>