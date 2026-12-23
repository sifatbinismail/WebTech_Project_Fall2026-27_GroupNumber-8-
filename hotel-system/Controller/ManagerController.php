<?php
require_once __DIR__ . "/../Model/ManagerModel.php";

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION["logged_in"]) || ($_SESSION["user_role"] ?? "") != "manager") {
    header("Location: ManagerLogin.php");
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

function validateTaskText($text)
{
    if ($text == "") {
        return "Enter the task.";
    }
    if (strlen($text) < 5) {
        return "Task must be at least 5 characters.";
    }
    return "";
}

function validateTaskWorker($worker)
{
    if ($worker == "") {
        return "Enter the staff name.";
    }
    if (!preg_match("/^[a-zA-Z .]{3,50}$/", $worker)) {
        return "Staff name must be at least 3 letters.";
    }
    return "";
}

$managerModel = new ManagerModel();
$managerId = $_SESSION["user_id"] ?? null;
$managerName = $_SESSION["user_name"] ?? "Manager";

// Room er ajax er kaj
if (isset($_POST["filterRooms"])) {
    $search = trim($_POST["search"] ?? "");
    $status = trim($_POST["status"] ?? "All");
    $rooms = $managerModel->getRooms($search, $status);

    if (count($rooms) == 0) {
        echo "<tr><td colspan='6'>No rooms found</td></tr>";
        exit();
    }

    foreach ($rooms as $r) {
        $id = (int)$r["id"];
        $num = htmlspecialchars($r["room_number"]);
        $rtype = htmlspecialchars($r["room_type"]);
        $floor = (int)$r["floor"];
        $price = number_format((float)$r["price"], 0);
        $st = htmlspecialchars($r["status"]);

        echo "<tr>";
        echo "<td>" . $num . "</td>";
        echo "<td>" . $rtype . "</td>";
        echo "<td>" . $floor . "</td>";
        echo "<td>$" . $price . "</td>";
        echo "<td><span class='badge " . $st . "'>" . $st . "</span></td>";
        echo "<td>";
        echo "<a href='Manager.php?section=rooms&edit_room=" . $id . "'><button type='button'>Edit</button></a>";
        echo "<form method='post' action='Manager.php' style='display:inline;' onsubmit=\"return confirm('Delete room " . $num . "?');\">";
        echo "<input type='hidden' name='room_id' value='" . $id . "'>";
        echo "<button type='submit' name='deleteRoomSubmit' class='danger'>Delete</button>";
        echo "</form>";
        echo "</td>";
        echo "</tr>";
    }
    exit();
}

// Ajax er kaj ektar moddhei korchi
if (isset($_POST["filterTasks"])) {
    $status = trim($_POST["status"] ?? "All");
    $tasks = $managerModel->getTasks($status);

    if (count($tasks) == 0) {
        echo "<tr><td colspan='5'>No tasks found</td></tr>";
        exit();
    }

    foreach ($tasks as $t) {
        $id = (int)$t["id"];
        $room = htmlspecialchars($t["room_number"]);
        $text = htmlspecialchars($t["task_text"]);
        $worker = htmlspecialchars($t["assigned_to"]);
        $st = htmlspecialchars($t["status"]);

        echo "<tr>";
        echo "<td>" . $room . "</td>";
        echo "<td>" . $text . "</td>";
        echo "<td>" . $worker . "</td>";
        echo "<td><span class='badge " . $st . "'>" . $st . "</span></td>";
        echo "<td>";
        if ($t["status"] == "Pending") {
            echo "<form method='post' action='Manager.php' style='display:inline;'>";
            echo "<input type='hidden' name='task_id' value='" . $id . "'>";
            echo "<button type='submit' name='markDoneSubmit'>Mark Done</button>";
            echo "</form>";
        }
        echo "<a href='Manager.php?section=tasks&edit_task=" . $id . "'><button type='button'>Edit</button></a>";
        echo "<form method='post' action='Manager.php' style='display:inline;' onsubmit=\"return confirm('Delete this task?');\">";
        echo "<input type='hidden' name='task_id' value='" . $id . "'>";
        echo "<button type='submit' name='deleteTaskSubmit' class='danger'>Delete</button>";
        echo "</form>";
        echo "</td>";
        echo "</tr>";
    }
    exit();
}

$roomTypes = [
    "Standard" => 50,
    "Deluxe"   => 90,
    "Suite"    => 150
];
$validRoomStatuses = ["Available", "Occupied", "Maintenance"];
$validTaskStatuses = ["Pending", "Done"];

$activeSection = (($_GET["section"] ?? "") == "tasks") ? "tasks" : "rooms";

$editRoomId = 0;
$roomType = "Standard";
$roomStatus = "Available";
$roomNumber = $roomFloor = $roomError = $roomMsg = "";

$editTaskId = 0;
$taskStatus = "Pending";
$taskRoom = $taskText = $taskWorker = $taskError = $taskMsg = "";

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

if (isset($_GET["edit_task"])) {
    $foundTask = $managerModel->getTaskById((int)$_GET["edit_task"]);
    if ($foundTask) {
        $activeSection = "tasks";
        $editTaskId = (int)$foundTask["id"];
        $taskRoom = $foundTask["room_number"];
        $taskText = $foundTask["task_text"];
        $taskWorker = $foundTask["assigned_to"];
        $taskStatus = $foundTask["status"];
    }
}

if (($_SERVER["REQUEST_METHOD"] ?? "") == "POST") {

    if (isset($_POST["saveRoomSubmit"])) {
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
                $managerModel->addRoom($roomNumber, $roomType, $floorNum, $price, $roomStatus, $managerId);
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

    if (isset($_POST["deleteRoomSubmit"])) {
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

    if (isset($_POST["saveTaskSubmit"])) {
        $activeSection = "tasks";
        $editTaskId = (int)($_POST["edit_task_id"] ?? 0);
        $taskRoom = trim($_POST["task_room"] ?? "");
        $taskText = trim($_POST["task_text"] ?? "");
        $taskWorker = trim($_POST["task_worker"] ?? "");
        $taskStatus = trim($_POST["task_status"] ?? "");

        if ($taskRoom == "" || !$managerModel->roomNumberExists($taskRoom, 0)) {
            $taskError = "Add a room first, then select a valid room.";
        }
        if ($taskError == "") {
            $taskError = validateTaskText($taskText);
        }
        if ($taskError == "") {
            $taskError = validateTaskWorker($taskWorker);
        }
        if ($taskError == "" && !in_array($taskStatus, $validTaskStatuses)) {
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

    if (isset($_POST["deleteTaskSubmit"])) {
        $activeSection = "tasks";
        $tid = (int)($_POST["task_id"] ?? 0);
        if ($tid > 0) {
            $managerModel->deleteTask($tid);
            $taskMsg = "Task deleted.";
        }
    }

    if (isset($_POST["markDoneSubmit"])) {
        $activeSection = "tasks";
        $tid = (int)($_POST["task_id"] ?? 0);
        if ($tid > 0) {
            $taskMsg = $managerModel->markTaskDone($tid);
        }
    }
}

$allRooms = $managerModel->getRooms("", "All");
$allTasks = $managerModel->getTasks("All");
?>