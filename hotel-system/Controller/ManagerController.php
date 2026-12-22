<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Block unauthorized access to Manager Portal
if (empty($_SESSION["logged_in"]) || ($_SESSION["user_role"] ?? "") !== "manager") {
    header("Location: ManagerLogin.php");
    exit();
}

require_once __DIR__ . "/../Model/ManagerModel.php";

function cleanField($val) {
    return stripslashes(trim($val));
}

$managerModel = new ManagerModel();

$roomTypes = [
    "Standard" => 50,
    "Deluxe"   => 90,
    "Suite"    => 150
];
$validRoomStatuses = ["Available", "Occupied", "Maintenance"];
$validTaskStatuses = ["Pending", "Done"];

$activeSection = (isset($_GET["section"]) && $_GET["section"] == "tasks") ? "tasks" : "rooms";

// Room form kore nichi
$editRoomId = 0;
$roomType = "Standard";
$roomStatus = "Available";
$roomNumber = $roomFloor = $roomError = $roomMsg = "";

// Task form kore nichi
$editTaskId = 0;
$taskStatus = "Pending";
$taskRoom = $taskText = $taskWorker = $taskError = $taskMsg = "";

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

// Edit click korle task add korar option new form ee show korbe
if (isset($_GET["edit_task"])) {
    $tid = (int) $_GET["edit_task"];
    $foundTask = $managerModel->getTaskById($tid);
    if ($foundTask) {
        $activeSection = "tasks";
        $editTaskId = (int) $foundTask["id"];
        $taskRoom = $foundTask["room_number"];
        $taskText = $foundTask["task_text"];
        $taskWorker = $foundTask["assigned_to"];
        $taskStatus = $foundTask["status"];
    }
}

// POST form submissions handle kore 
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

            // Room reset korar pore abar basic ee fire asbe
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

    // 3. Add or Update Task
    elseif ($action == "save_task") {
        $activeSection = "tasks";
        $editTaskId = (int) ($_POST["edit_task_id"] ?? 0);
        $taskRoom = cleanField($_POST["task_room"] ?? "");
        $taskText = cleanField($_POST["task_text"] ?? "");
        $taskWorker = cleanField($_POST["task_worker"] ?? "");
        $taskStatus = cleanField($_POST["task_status"] ?? "");

        if ($taskRoom == "" || !$managerModel->roomNumberExists($taskRoom, 0)) {
            $taskError = "Add a room first, then select a valid room.";
        } elseif ($taskText == "") {
            $taskError = "Enter the task description.";
        } elseif (strlen($taskText) < 5) {
            $taskError = "Task must be at least 5 characters.";
        } elseif ($taskWorker == "") {
            $taskError = "Enter the staff name.";
        } elseif (strlen($taskWorker) < 3 || !preg_match("/^[a-zA-Z .]+$/", $taskWorker)) {
            $taskError = "Staff name must be at least 3 letters.";
        } elseif (!in_array($taskStatus, $validTaskStatuses)) {
            $taskError = "Select a valid task status.";
        }

        if ($taskError == "") {
            if ($editTaskId == 0) {
                $managerModel->addTask($taskRoom, $taskText, $taskWorker, $taskStatus);
                $taskMsg = "Task added.";
            } else {
                $managerModel->updateTask($editTaskId, $taskRoom, $taskText, $taskWorker, $taskStatus);
                $taskMsg = "Task updated.";
            }

            $editTaskId = 0;
            $taskStatus = "Pending";
            $taskText = $taskWorker = "";
        }
    }

    // 4. Delete Task
    elseif ($action == "delete_task") {
        $activeSection = "tasks";
        $tid = (int) ($_POST["task_id"] ?? 0);
        if ($tid > 0) {
            $managerModel->deleteTask($tid);
            $taskMsg = "Task deleted.";
        }
    }

    // 5. Mark Task Done
    elseif ($action == "mark_done") {
        $activeSection = "tasks";
        $tid = (int) ($_POST["task_id"] ?? 0);
        if ($tid > 0) {
            $taskMsg = $managerModel->markTaskDone($tid);
        }
    }
}

// Fetch latest lists for the Manager page
$allRooms = $managerModel->getRooms("", "All");
$allTasks = $managerModel->getTasks("All");
?>