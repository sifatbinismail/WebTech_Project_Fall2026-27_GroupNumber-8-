<?php
require_once __DIR__ , "/../Controller/ManagerController.php";
?>
<!DOCTYPE html>
<html lang="en-US">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manager Portal</title>
    <link rel="stylesheet" href="../Design/Manager.css">
    //Ajax er path add kora lagbo
</head>
<body>

<div class="topbar">
    <div class="brand">The Grand Palace<small>Manager Portal</small></div>
    <div class="topright">
        <span><?php echo htmlspecialchars($_SESSION["user_name"] ?? "Manager"); ?></span>
        <a href="../Controller/LogoutController.php">Logout</a>
    </div>
</div>

<div class="wrap">

    <!-- Bam pashe sidebar, 2 ta link -->
    <div class="sidebar">
        <h4>Manager Menu</h4>
        <a href="Manager.php?section=rooms" id="menuRooms" class="<?php echo ($activeSection == 'rooms') ? 'active' : ''; ?>" onclick="return showSection('rooms')">Rooms</a>
        <a href="Manager.php?section=tasks" id="menuTasks" class="<?php echo ($activeSection == 'tasks') ? 'active' : ''; ?>" onclick="return showSection('tasks')">Housekeeping Tasks</a>
    </div>

    <!-- Dan pashe main content -->
    <div class="content">
       <div id="roomsSection" style="<?php echo ($activeSection == 'rooms') ? '' : 'display:none'; ?>">
            <div class="crumb">Manager / Rooms</div>
            <h1 class="title">Room Management</h1>
            <p class="desc">Add, update and remove hotel rooms.</p>

            <div class="card">
                <h2>Add / Edit Room</h2>
                <p id="RoomMode" class="mgr-mode">
                    <?php echo ($editRoomId > 0) ? "Mode: Editing room " . htmlspecialchars($roomNumber) : "Mode: Add new room"; ?>
                </p>
                <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" novalidate>
                    <input type="hidden" name="form_action" value="save_room">
                    <input type="hidden" name="edit_room_id" value="<?php echo (int)$editRoomId; ?>">
                    <fieldset>
                        <legend>Room Information</legend>

                        <label for="RoomNumber">Room Number</label>
                        <input type="text" id="RoomNumber" name="room_number" value="<?php echo htmlspecialchars($roomNumber); ?>" placeholder="e.g. 101">

                        <label for="RoomType">Room Type</label>
                        <select id="RoomType" name="room_type">
                            <?php foreach ($roomTypes as $typeName => $typePrice): ?>
                                <option value="<?php echo $typeName; ?>" <?php echo ($roomType == $typeName) ? 'selected' : ''; ?>>
                                    <?php echo $typeName . " ($" . $typePrice . ")"; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <label for="RoomFloor">Floor (1-20)</label>
                        <input type="number" id="RoomFloor" name="room_floor" value="<?php echo htmlspecialchars($roomFloor); ?>" placeholder="e.g. 1">

                        <label for="RoomStatus">Status</label>
                        <select id="RoomStatus" name="room_status">
                            <?php foreach ($validRoomStatuses as $st): ?>
                                <option value="<?php echo $st; ?>" <?php echo ($roomStatus == $st) ? 'selected' : ''; ?>>
                                    <?php echo $st; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <p class="error" id="RoomError"><?php echo htmlspecialchars($roomError); ?></p>
                        <br>
                        <button type="submit"><?php echo ($editRoomId > 0) ? "Update Room" : "Add Room"; ?></button>
                        <a href="Manager.php?section=rooms"><button type="button" class="light">Clear</button></a>
                    </fieldset>
                </form>
                <p class="ok" id="RoomMsg"><?php echo htmlspecialchars($roomMsg); ?></p>
            </div>

            <div class="card">
                <h2>Room List</h2>
                <p class="sub">Search by room number or filter by status.</p>
                <input type="text" id="SearchRoom" onkeyup="filterRoomsAjax()" placeholder="Search room number">
                <select id="FilterStatus" onchange="filterRoomsAjax()">
                    <option value="All">All statuses</option>
                    <option value="Available">Available</option>
                    <option value="Occupied">Occupied</option>
                    <option value="Maintenance">Maintenance</option>
                </select>
                <table class="datatable" id="roomTable">
                    <thead>
                        <tr><th>Room No</th><th>Type</th><th>Floor</th><th>Price</th><th>Status</th><th>Action</th></tr>
                    </thead>
                    <tbody id="roomTableBody">
                        <?php if (count($allRooms) == 0): ?>
                            <tr><td colspan="6">No rooms found</td></tr>
                        <?php else: ?>
                            <?php foreach ($allRooms as $r): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($r["room_number"]); ?></td>
                                    <td><?php echo htmlspecialchars($r["room_type"]); ?></td>
                                    <td><?php echo (int)$r["floor"]; ?></td>
                                    <td>$<?php echo number_format((float)$r["price"], 0); ?></td>
                                    <td><span class="badge <?php echo htmlspecialchars($r["status"]); ?>"><?php echo htmlspecialchars($r["status"]); ?></span></td>
                                    <td>
                                        <a href="Manager.php?section=rooms&edit_room=<?php echo (int)$r['id']; ?>"><button type="button">Edit</button></a>
                                        <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" style="display:inline;" onsubmit="return confirm('Delete room <?php echo htmlspecialchars($r['room_number']); ?>?');">
                                            <input type="hidden" name="form_action" value="delete_room">
                                            <input type="hidden" name="room_id" value="<?php echo (int)$r['id']; ?>">
                                            <button type="submit" class="danger">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Housekeeping Tasks age jate na dekhay eijonno korchi -->
        <div id="tasksSection" style="<?php echo ($activeSection == 'tasks') ? '' : 'display:none'; ?>">
            <div class="crumb">Manager / Hotel Care</div>
            <h1 class="title">Housekeeping &amp; Maintenance Tasks</h1>
            <p class="desc">Create tasks for staff, track what is pending and mark finished work as done.</p>

            <div class="card">
                <h2>Add / Edit Task</h2>
                <p class="sub">The room list comes from the rooms you added.</p>
                <p id="TaskMode" class="mgr-mode">
                    <?php echo ($editTaskId > 0) ? "Mode: Editing task of room " . htmlspecialchars($taskRoom) : "Mode: Add new task"; ?>
                </p>
                <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" novalidate>
                    <input type="hidden" name="form_action" value="save_task">
                    <input type="hidden" name="edit_task_id" value="<?php echo (int)$editTaskId; ?>">
                    <fieldset>
                        <legend>Task Information</legend>

                        <label for="TaskRoom">Room</label>
                        <select id="TaskRoom" name="task_room">
                            <?php foreach ($allRooms as $r): ?>
                                <option value="<?php echo htmlspecialchars($r['room_number']); ?>" <?php echo ($taskRoom == $r['room_number']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($r['room_number']) . " (" . htmlspecialchars($r['room_type']) . ")"; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <label for="TaskText">Task</label>
                        <input type="text" id="TaskText" name="task_text" value="<?php echo htmlspecialchars($taskText); ?>" placeholder="e.g. Clean bathroom">

                        <label for="TaskWorker">Assigned To</label>
                        <input type="text" id="TaskWorker" name="task_worker" value="<?php echo htmlspecialchars($taskWorker); ?>" placeholder="Staff name">

                        <label for="TaskStatus">Status</label>
                        <select id="TaskStatus" name="task_status">
                            <?php foreach ($validTaskStatuses as $st): ?>
                                <option value="<?php echo $st; ?>" <?php echo ($taskStatus == $st) ? 'selected' : ''; ?>>
                                    <?php echo $st; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <p class="error" id="TaskError"><?php echo htmlspecialchars($taskError); ?></p>
                        <br>
                        <button type="submit"><?php echo ($editTaskId > 0) ? "Update Task" : "Add Task"; ?></button>
                        <a href="Manager.php?section=tasks"><button type="button" class="light">Clear</button></a>
                    </fieldset>
                </form>
                <p class="ok" id="TaskMsg"><?php echo htmlspecialchars($taskMsg); ?></p>
            </div>

            <div class="card">
                <h2>Task List</h2>
                <p class="sub">Filter the list by status.</p>
                <select id="FilterTask" onchange="filterTasksAjax()">
                    <option value="All">All statuses</option>
                    <option value="Pending">Pending</option>
                    <option value="Done">Done</option>
                </select>
                <table class="datatable" id="taskTable">
                    <thead>
                        <tr><th>Room</th><th>Task</th><th>Assigned To</th><th>Status</th><th>Action</th></tr>
                    </thead>
                    <tbody id="taskTableBody">
                        <?php if (count($allTasks) == 0): ?>
                            <tr><td colspan="5">No tasks found</td></tr>
                        <?php else: ?>
                            <?php foreach ($allTasks as $t): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($t["room_number"]); ?></td>
                                    <td><?php echo htmlspecialchars($t["task_text"]); ?></td>
                                    <td><?php echo htmlspecialchars($t["assigned_to"]); ?></td>
                                    <td><span class="badge <?php echo htmlspecialchars($t["status"]); ?>"><?php echo htmlspecialchars($t["status"]); ?></span></td>
                                    <td>
                                        <?php if ($t["status"] == "Pending"): ?>
                                            <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" style="display:inline;">
                                                <input type="hidden" name="form_action" value="mark_done">
                                                <input type="hidden" name="task_id" value="<?php echo (int)$t['id']; ?>">
                                                <button type="submit">Mark Done</button>
                                            </form>
                                        <?php endif; ?>
                                        <a href="Manager.php?section=tasks&edit_task=<?php echo (int)$t['id']; ?>"><button type="button">Edit</button></a>
                                        <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" style="display:inline;" onsubmit="return confirm('Delete this task?');">
                                            <input type="hidden" name="form_action" value="delete_task">
                                            <input type="hidden" name="task_id" value="<?php echo (int)$t['id']; ?>">
                                            <button type="submit" class="danger">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<div class="footer">© 2026 Hotel Reservation System · Manager Portal</div>
</body>
</html>