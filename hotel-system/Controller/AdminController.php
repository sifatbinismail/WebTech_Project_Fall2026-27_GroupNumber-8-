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

function roomRows($rooms)
{
    if (count($rooms) == 0) {
        echo "<tr><td colspan='6'>No rooms found</td></tr>";
    }
    foreach ($rooms as $r) {
        $id = (int)$r["id"];
        echo "<tr><td>" . htmlspecialchars($r["room_number"]) . "</td>";
        echo "<td>" . htmlspecialchars($r["room_type"]) . "</td>";
        echo "<td>" . (int)$r["floor"] . "</td>";
        echo "<td>$" . number_format((float)$r["price"], 0) . "</td>";
        echo "<td>" . htmlspecialchars($r["status"]) . "</td>";
        echo "<td><a href='Admin.php?section=rooms&edit_room=$id'>Edit</a> ";
        echo "<form method='post' action='Admin.php' style='display:inline' onsubmit=\"return confirm('Delete this room?')\">";
        echo "<input type='hidden' name='form_action' value='delete_room'><input type='hidden' name='room_id' value='$id'>";
        echo "<button type='submit' class='danger adm-action-btn'>Delete</button></form></td></tr>";
    }
}

function taskRows($tasks)
{
    if (count($tasks) == 0) {
        echo "<tr><td colspan='5'>No tasks found</td></tr>";
    }
    foreach ($tasks as $t) {
        $id = (int)$t["id"];
        echo "<tr><td>" . htmlspecialchars($t["room_number"]) . "</td>";
        echo "<td>" . htmlspecialchars($t["task_text"]) . "</td>";
        echo "<td>" . htmlspecialchars($t["assigned_to"]) . "</td>";
        echo "<td>" . htmlspecialchars($t["status"]) . "</td>";
        echo "<td><a href='Admin.php?section=rooms&edit_task=$id'>Edit</a> ";
        echo "<form method='post' action='Admin.php' style='display:inline'><input type='hidden' name='task_id' value='$id'>";
        if ($t["status"] == "Pending") {
            echo "<button type='submit' name='form_action' value='done_task' class='adm-action-btn'>Mark Done</button> ";
        }
        echo "<button type='submit' name='form_action' value='delete_task' class='danger adm-action-btn' onclick=\"return confirm('Delete this task?')\">Delete</button></form></td></tr>";
    }
}

$adminModel = new AdminModel();
$managerModel = new ManagerModel();

// AJAX er kaj (Manager er moto)
if (isset($_POST["filterRooms"])) {
    roomRows($managerModel->getRooms(trim($_POST["search"] ?? ""), trim($_POST["status"] ?? "All")));
    exit();
}
if (isset($_POST["filterTasks"])) {
    taskRows($managerModel->getTasks(trim($_POST["status"] ?? "All")));
    exit();
}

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

$editTaskId = 0;
$taskStatus = "Pending";
$taskRoom = $taskText = $taskWorker = $taskError = $taskMsg = "";

if (isset($_GET["edit_task"])) {
    $foundTask = $managerModel->getTaskById((int)$_GET["edit_task"]);
    if ($foundTask) {
        $activeSection = "rooms";
        $editTaskId = (int)$foundTask["id"];
        $taskRoom = $foundTask["room_number"];
        $taskText = $foundTask["task_text"];
        $taskWorker = $foundTask["assigned_to"];
        $taskStatus = $foundTask["status"];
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
                $managerModel->addRoom($roomNumber, $roomType, $floorNum, $price, $roomStatus, $_SESSION["user_id"] ?? null);
                $roomMsg = "Room " . $roomNumber . " added.";
            } else {
                $managerModel->updateRoom($editRoomId, $roomNumber, $roomType, $floorNum, $price, $roomStatus);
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
                $managerModel->deleteRoom($rid);
                $roomMsg = "Room " . $room["room_number"] . " deleted.";
            }
        }
    }

    if ($action == "save_task") {
        $activeSection = "rooms";
        $editTaskId = (int)($_POST["edit_task_id"] ?? 0);
        $taskRoom = trim($_POST["task_room"] ?? "");
        $taskText = trim($_POST["task_text"] ?? "");
        $taskWorker = trim($_POST["task_worker"] ?? "");
        $taskStatus = trim($_POST["task_status"] ?? "");

        if ($taskRoom == "" || !$managerModel->roomNumberExists($taskRoom, 0)) {
            $taskError = "Select a valid room.";
        } elseif (strlen($taskText) < 5) {
            $taskError = "Task must be at least 5 characters.";
        } elseif (!preg_match("/^[a-zA-Z .]{3,50}$/", $taskWorker)) {
            $taskError = "Staff name must be at least 3 letters.";
        } elseif (!in_array($taskStatus, ["Pending", "Done"])) {
            $taskError = "Select a valid task status.";
        } else {
            if ($editTaskId == 0) {
                $managerModel->addTask($taskRoom, $taskText, $taskWorker, $taskStatus);
                $taskMsg = "Task added.";
            } else {
                $managerModel->updateTask($editTaskId, $taskRoom, $taskText, $taskWorker, $taskStatus);
                $taskMsg = "Task updated.";
            }
            $editTaskId = 0;
            $taskStatus = "Pending";
            $taskRoom = $taskText = $taskWorker = "";
        }
    }

    if ($action == "delete_task") {
        $activeSection = "rooms";
        $managerModel->deleteTask((int)($_POST["task_id"] ?? 0));
        $taskMsg = "Task deleted.";
    }

    if ($action == "done_task") {
        $activeSection = "rooms";
        $taskMsg = $managerModel->markTaskDone((int)($_POST["task_id"] ?? 0));
    }

    if ($action == "delete_account") {
        $activeSection = "accounts";
        $id = (int)($_POST["account_id"] ?? 0);
        $accountMsg = $adminModel->deleteAccount($id) ? "Account deleted." : "This account cannot be deleted.";
    }
}

$allAccounts = $adminModel->getAccounts();
$allRooms = $managerModel->getRooms("", "All");
$allTasks = $managerModel->getTasks("All");
?>