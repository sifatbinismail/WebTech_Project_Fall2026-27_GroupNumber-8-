<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Block unauthorized access to Admin Portal
if (empty($_SESSION["logged_in"]) || ($_SESSION["user_role"] ?? "") !== "admin") {
    header("Location: AdminLogin.php");
    exit();
}

require_once __DIR__ . "/../Model/AdminModel.php";

function cleanField($val) {
    return stripslashes(trim($val));
}

$adminModel = new AdminModel();
$managerModel = new ManagerModel();

$roomTypes = [
    "Standard" => 50,
    "Deluxe"   => 90,
    "Suite"    => 150
];
$validRoomStatuses = ["Available", "Occupied", "Maintenance"];

$activeSection = $_GET["section"] ?? "dashboard";
if (!in_array($activeSection, ["dashboard", "accounts", "rooms", "reservations", "frontdesk", "feedback"])) {
    $activeSection = "dashboard";
}

$editRoomId = 0;
$roomType = "Standard";
$roomStatus = "Available";
$roomNumber = $roomFloor = $roomError = $roomMsg = $accountMsg = "";

// Edit ee click korle room new form ee show korbe
if (isset($_GET["edit_room"])) {
    $rid = (int) $_GET["edit_room"];
    $foundRoom = $managerModel->getRoomById($rid);
    if ($foundRoom) {
        $activeSection = "rooms";
        $editRoomId = (int) $foundRoom["id"];
        $roomNumber = $foundRoom["room_number"];
        $roomType = $foundRoom["room_type"];
        $roomFloor = $foundRoom["floor"];
        $roomStatus = $foundRoom["status"];
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $action = $_POST["form_action"] ?? "";

    // 1. Add or Update Room
    if ($action == "save_room") {
        $activeSection = "rooms";
        $editRoomId = (int) ($_POST["edit_room_id"] ?? 0);
        $roomNumber = cleanField($_POST["room_number"] ?? "");
        $roomType = cleanField($_POST["room_type"] ?? "");
        $roomFloor = cleanField($_POST["room_floor"] ?? "");
        $roomStatus = cleanField($_POST["room_status"] ?? "");

        if ($roomNumber == "") {
            $roomError = "Enter the room number.";
        } elseif (!preg_match("/^[0-9]{3,4}$/", $roomNumber)) {
            $roomError = "Room number must be 3 or 4 digits.";
        } elseif ($managerModel->roomNumberExists($roomNumber, $editRoomId)) {
            $roomError = "This room number already exists.";
        } elseif (!array_key_exists($roomType, $roomTypes)) {
            $roomError = "Select a valid room type.";
        } elseif ($roomFloor == "" || !ctype_digit($roomFloor) || (int)$roomFloor < 1 || (int)$roomFloor > 20) {
            $roomError = "Floor must be a whole number from 1 to 20.";
        } elseif (!in_array($roomStatus, $validRoomStatuses)) {
            $roomError = "Select a valid room status.";
        }

        if ($roomError == "") {
            $price = $roomTypes[$roomType];
            $floorNum = (int) $roomFloor;

            if ($editRoomId == 0) {
                $managerModel->addRoom($roomNumber, $roomType, $floorNum, $price, $roomStatus);
                $roomMsg = "Room " . $roomNumber . " added.";
            } else {
                $existing = $managerModel->getRoomById($editRoomId);
                $oldNum = $existing ? $existing["room_number"] : $roomNumber;
                $managerModel->updateRoom($editRoomId, $roomNumber, $oldNum, $roomType, $floorNum, $price, $roomStatus);
                $roomMsg = "Room " . $roomNumber . " updated.";
            }

            $editRoomId = 0;
            $roomType = "Standard";
            $roomStatus = "Available";
            $roomNumber = $roomFloor = "";
        }
    }

    // 2. Delete Room
    elseif ($action == "delete_room") {
        $activeSection = "rooms";
        $rid = (int) ($_POST["room_id"] ?? 0);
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

    // 3. Delete Account
    elseif ($action == "delete_account") {
        $activeSection = "accounts";
        $id = (int) ($_POST["account_id"] ?? 0);
        $accountMsg = $adminModel->deleteAccount($id) ? "Account deleted." : "This account cannot be deleted.";
    }
}

$allAccounts = $adminModel->getAccounts();
$allRooms = $managerModel->getRooms("", "All");
?>