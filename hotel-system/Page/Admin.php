<?php
require_once __DIR__ . "/../Controller/AdminController.php";
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>The Grand Palace | Admin Dashboard</title>
    <link rel="stylesheet" href="../Design/Style.css">
    <link rel="stylesheet" href="../Design/Admin.css">
    <script src="../JS/Admin.js" defer></script>
    <script src="../JS/AdminAjax.js" defer></script>
    <script>
        // Database er data dashboard ee dekhanor jonno
        function loadDbData() {
            adminAccounts = <?php echo json_encode(array_map(function ($u) {
                return ["first" => $u["first_name"], "last" => $u["last_name"], "email" => $u["email"],
                        "phone" => $u["phone"], "role" => ucfirst($u["role"]), "status" => "Active"];
            }, $allAccounts), JSON_HEX_TAG); ?>;
            adminRooms = <?php echo json_encode(array_map(function ($r) {
                return ["number" => $r["room_number"], "type" => $r["room_type"],
                        "floor" => (int) $r["floor"], "status" => $r["status"]];
            }, $allRooms), JSON_HEX_TAG); ?>;
        }
    </script>
</head>

<body onload="loadDbData(); initAdmin(); showAdminSection('<?php echo $activeSection; ?>')">

    <!-- ===================== TOP BAR ===================== -->
    <div class="topbar adm-topbar">
        <div class="brand">The Grand Palace <small>Administration.</small></div>
        <div class="topright">
            <span class="adm-user-label"><?php echo htmlspecialchars($_SESSION["user_name"] ?? "Administrator"); ?></span>
            <a href="../Controller/LogoutController.php">Logout</a>
        </div>
    </div>

    <div class="wrap adm-wrap">

        <!-- ===================== SIDEBAR ===================== -->
        <aside class="sidebar adm-sidebar">
            <h4>ADMIN WORKSPACE</h4>
            <a href="#" id="admMenuDashboard" class="active" onclick="return showAdminSection('dashboard')">Dashboard</a>
            <a href="#" id="admMenuAccounts" onclick="return showAdminSection('accounts')">Manage Account</a>
            <a href="#" id="admMenuRooms" onclick="return showAdminSection('rooms')">Room &amp; Housekeeping Management</a>
            <a href="#" id="admMenuReservations" onclick="return showAdminSection('reservations')">Reservation Management</a>
            <a href="#" id="admMenuFrontdesk" onclick="return showAdminSection('frontdesk')">Front Desk &amp; Payment</a>
            <a href="#" id="admMenuFeedback" onclick="return showAdminSection('feedback')">User &amp; Feedback Management</a>
            <div class="adm-sidebar-note">
                THE GRAND PALACE<br>
                <span>Hotel Management System · Phase 1</span>
            </div>
        </aside>

        <main class="content adm-content">

            <!-- ===================== DASHBOARD ===================== -->
            <section id="admDashboardSection">
                <div class="crumb">ADMINISTRATION / OVERVIEW</div>
                <h1 class="title">Dashboard Overview</h1>
                <p class="desc">A central view of the sample hotel records from all role modules.</p>

                <div class="adm-welcome card">
                    <div>
                        <p class="adm-eyebrow">WELCOME BACK</p>
                        <h2>Administrator</h2>
                        <p>Review and manage the demonstration records in one workspace.</p>
                    </div>
                    <div class="adm-welcome-mark">GP</div>
                </div>

                <div class="adm-stat-grid">
                    <div class="adm-stat-card">
                        <span class="adm-stat-icon adm-blue">A</span>
                        <div>
                            <p>Accounts</p>
                            <h2 id="dashAccounts">0</h2>
                        </div>
                    </div>
                    <div class="adm-stat-card">
                        <span class="adm-stat-icon adm-green">R</span>
                        <div>
                            <p>Rooms</p>
                            <h2 id="dashRooms">0</h2>
                        </div>
                    </div>
                    <div class="adm-stat-card">
                        <span class="adm-stat-icon adm-purple">B</span>
                        <div>
                            <p>Reservations</p>
                            <h2 id="dashReservations">0</h2>
                        </div>
                    </div>
                    <div class="adm-stat-card">
                        <span class="adm-stat-icon adm-gold">P</span>
                        <div>
                            <p>Payments</p>
                            <h2 id="dashPayments">0</h2>
                        </div>
                    </div>
                </div>

                <div class="adm-two-column">
                    <div class="card adm-panel-card">
                        <div class="adm-card-heading">
                            <div>
                                <h2>Room Status</h2>
                                <p class="sub">Current room sample records</p>
                            </div>
                            <a href="#" onclick="return showAdminSection('rooms')">Manage</a>
                        </div>
                        <div id="dashRoomSummary"></div>
                    </div>

                    <div class="card adm-panel-card">
                        <div class="adm-card-heading">
                            <div>
                                <h2>Reservation Status</h2>
                                <p class="sub">Current reservation sample records</p>
                            </div>
                            <a href="#" onclick="return showAdminSection('reservations')">View all</a>
                        </div>
                        <div id="dashReservationSummary"></div>
                    </div>
                </div>

                <div class="card adm-panel-card">
                    <div class="adm-card-heading">
                        <div>
                            <h2>Recent Activity</h2>
                            <p class="sub">Sample front-desk activity</p>
                        </div>
                        <a href="#" onclick="return showAdminSection('frontdesk')">Front desk</a>
                    </div>
                    <div id="dashRecent"></div>
                </div>
            </section>

            <!-- ===================== MANAGE ACCOUNT ===================== -->
                        <section id="admAccountsSection" style="display:none">
                <div class="crumb">ADMINISTRATION / MANAGE ACCOUNT</div>
                <h1 class="title">Manage Account</h1>
                <p class="desc">All registered accounts, newest first.</p>

                <div class="card adm-panel-card">
                    <h2>New Accounts</h2>
                    <p class="ok"><?php echo htmlspecialchars($accountMsg); ?></p>
                    <div class="adm-table-wrap">
                        <table class="datatable adm-table">
                            <tr><th>Name</th><th>Email</th><th>Birthday</th><th>Phone</th><th>Role</th><th>Action</th></tr>
                            <?php foreach ($allAccounts as $u): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($u["first_name"] . " " . $u["last_name"]); ?></td>
                                    <td><?php echo htmlspecialchars($u["email"]); ?></td>
                                    <td><?php echo htmlspecialchars($u["birthday"]); ?></td>
                                    <td><?php echo htmlspecialchars($u["phone"]); ?></td>
                                    <td><?php echo htmlspecialchars(ucfirst($u["role"])); ?></td>
                                    <td>
                                        <?php if ($u["role"] != "admin"): ?>
                                            <form method="post" action="Admin.php" onsubmit="return confirm('Delete this account?')">
                                                <input type="hidden" name="form_action" value="delete_account">
                                                <input type="hidden" name="account_id" value="<?php echo (int) $u["id"]; ?>">
                                                <button type="submit" class="danger adm-action-btn">Delete</button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </table>
                    </div>
                </div>
            </section>
        
            <!-- ===================== ROOM & HOUSEKEEPING ===================== -->
            <section id="admRoomsSection" style="display:none">
                <div class="crumb">ADMINISTRATION / OPERATIONS</div>
                <h1 class="title">Room &amp; Housekeeping Management</h1>
                <p class="desc">Manage the room inventory and housekeeping task records copied from the Manager module.</p>

                              <!-- Add / Edit room -->
                <div class="card adm-panel-card">
                    <h2><?php echo ($editRoomId > 0) ? "Edit Room" : "Add Room"; ?></h2>
                    <form method="post" action="Admin.php" novalidate>
                        <input type="hidden" name="form_action" value="save_room">
                        <input type="hidden" name="edit_room_id" value="<?php echo (int) $editRoomId; ?>">
                        <div class="adm-form-grid">
                            <div>
                                <label>Room Number</label>
                                <input type="text" name="room_number" value="<?php echo htmlspecialchars($roomNumber); ?>">
                            </div>
                            <div>
                                <label>Room Type</label>
                                <select name="room_type">
                                    <?php foreach ($roomTypes as $typeName => $typePrice): ?>
                                        <option value="<?php echo $typeName; ?>" <?php echo ($roomType == $typeName) ? 'selected' : ''; ?>><?php echo $typeName . " ($" . $typePrice . ")"; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label>Floor</label>
                                <input type="number" name="room_floor" value="<?php echo htmlspecialchars($roomFloor); ?>">
                            </div>
                            <div>
                                <label>Status</label>
                                <select name="room_status">
                                    <?php foreach ($validRoomStatuses as $st): ?>
                                        <option <?php echo ($roomStatus == $st) ? 'selected' : ''; ?>><?php echo $st; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <p class="error"><?php echo htmlspecialchars($roomError); ?></p>
                        <p class="ok"><?php echo htmlspecialchars($roomMsg); ?></p>
                        <button type="submit">Save Room</button>
                        <a href="Admin.php?section=rooms">Clear</a>
                    </form>
                </div>

                <!-- Room inventory -->
                <div class="card adm-panel-card">
                    <h2>Room Inventory</h2>
                    <input type="text" id="SearchRoom" onkeyup="filterRoomsAjax()" placeholder="Search room number">
                    <select id="FilterStatus" onchange="filterRoomsAjax()">
                        <option value="All">All statuses</option>
                        <option>Available</option>
                        <option>Occupied</option>
                        <option>Maintenance</option>
                    </select>
                    <div class="adm-table-wrap">
                        <table class="datatable adm-table">
                            <thead><tr><th>Room</th><th>Type</th><th>Floor</th><th>Rate</th><th>Status</th><th>Actions</th></tr></thead>
                            <tbody id="roomTableBody"><?php roomRows($allRooms); ?></tbody>
                        </table>
                    </div>
                </div>

                <!-- Housekeeping tasks -->
                <div class="card adm-panel-card">
                    <div class="adm-card-heading">
                        <div>
                            <h2 id="taskFormTitle">Housekeeping Tasks</h2>
                            <p class="sub">Assign and update housekeeping work</p>
                        </div>
                    </div>
                    <form method="post" action="Admin.php" novalidate>
                        <input type="hidden" name="form_action" value="save_task">
                        <input type="hidden" name="edit_task_id" value="<?php echo (int) $editTaskId; ?>">
                        <div class="adm-form-grid">
                            <div>
                                <label>Room</label>
                                <select name="task_room">
                                    <?php foreach ($allRooms as $r): ?>
                                        <option <?php echo ($taskRoom == $r["room_number"]) ? 'selected' : ''; ?>><?php echo htmlspecialchars($r["room_number"]); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label>Task Description</label>
                                <input type="text" name="task_text" value="<?php echo htmlspecialchars($taskText); ?>">
                            </div>
                            <div>
                                <label>Assigned To</label>
                                <input type="text" name="task_worker" value="<?php echo htmlspecialchars($taskWorker); ?>">
                            </div>
                            <div>
                                <label>Status</label>
                                <select name="task_status">
                                    <option>Pending</option>
                                    <option <?php echo ($taskStatus == "Done") ? 'selected' : ''; ?>>Done</option>
                                </select>
                            </div>
                        </div>
                        <p class="error"><?php echo htmlspecialchars($taskError); ?></p>
                        <p class="ok"><?php echo htmlspecialchars($taskMsg); ?></p>
                        <button type="submit">Save Task</button>
                        <a href="Admin.php?section=rooms">Clear</a>
                    </form>
                    <select id="FilterTask" onchange="filterTasksAjax()">
                        <option value="All">All statuses</option>
                        <option>Pending</option>
                        <option>Done</option>
                    </select>
                    <div class="adm-table-wrap">
                        <table class="datatable adm-table">
                            <thead><tr><th>Room</th><th>Task</th><th>Assigned To</th><th>Status</th><th>Actions</th></tr></thead>
                            <tbody id="taskTableBody"><?php taskRows($allTasks); ?></tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- ===================== RESERVATIONS ===================== -->
            <section id="admReservationsSection" style="display:none">
                <div class="crumb">ADMINISTRATION / RESERVATIONS</div>
                <h1 class="title">Reservation Management</h1>
                <p class="desc">View and edit sample reservations from the Receptionist module.</p>

                <div class="card adm-panel-card">
                    <h2 id="resFormTitle">Add / Edit Reservation</h2>
                    <div class="adm-form-grid">
                        <div>
                            <label>Guest Name</label>
                            <input id="resGuest">
                        </div>
                        <div>
                            <label>Phone</label>
                            <input id="resPhone">
                        </div>
                        <div>
                            <label>Room Number</label>
                            <input id="resRoom">
                        </div>
                        <div>
                            <label>Check-in</label>
                            <input id="resIn" type="date">
                        </div>
                        <div>
                            <label>Check-out</label>
                            <input id="resOut" type="date">
                        </div>
                        <div>
                            <label>Status</label>
                            <select id="resStatus">
                                <option>Reserved</option>
                                <option>Checked-in</option>
                                <option>Checked-out</option>
                                <option>Cancelled</option>
                            </select>
                        </div>
                    </div>
                    <p id="resError" class="adm-error"></p>
                    <button type="button" onclick="saveReservation()">Save Reservation</button>
                    <button type="button" class="light" onclick="clearReservationForm()">Clear</button>
                </div>

                <div class="card adm-panel-card">
                    <div class="adm-card-heading">
                        <h2>Reservation Directory</h2>
                    </div>
                    <div id="reservationTable" class="adm-table-wrap"></div>
                </div>
            </section>

            <!-- ===================== FRONT DESK & PAYMENT ===================== -->
            <section id="admFrontdeskSection" style="display:none">
                <div class="crumb">ADMINISTRATION / FRONT DESK</div>
                <h1 class="title">Front Desk &amp; Payment</h1>
                <p class="desc">Review check-in / check-out activity and edit payment records.</p>

                <!-- Front desk overview -->
                <div class="card adm-panel-card">
                    <h2>Front Desk Overview</h2>
                    <div id="deskSummary"></div>
                    <div id="deskTable" class="adm-table-wrap"></div>
                </div>

                <!-- Payment management -->
                <div class="card adm-panel-card">
                    <h2>Payment Management</h2>
                    <div class="adm-form-grid">
                        <div>
                            <label>Booking / Reservation ID</label>
                            <input id="payBooking" type="number">
                        </div>
                        <div>
                            <label>Guest Name</label>
                            <input id="payGuest">
                        </div>
                        <div>
                            <label>Amount (USD)</label>
                            <input id="payAmount" type="number" min="1">
                        </div>
                        <div>
                            <label>Method</label>
                            <select id="payMethod">
                                <option>Cash</option>
                                <option>Card</option>
                                <option>Mobile Banking</option>
                            </select>
                        </div>
                        <div>
                            <label>Status</label>
                            <select id="payStatus">
                                <option>Unpaid</option>
                                <option>Paid</option>
                                <option>Refunded</option>
                            </select>
                        </div>
                    </div>
                    <p id="payError" class="adm-error"></p>
                    <button type="button" onclick="savePayment()">Add / Update Payment</button>
                    <div id="paymentTable" class="adm-table-wrap"></div>
                </div>
            </section>

            <!-- ===================== USER & FEEDBACK ===================== -->
            <section id="admFeedbackSection" style="display:none">
                <div class="crumb">ADMINISTRATION / USERS &amp; FEEDBACK</div>
                <h1 class="title">User &amp; Feedback Management</h1>
                <p class="desc">Review guest account details and manage sample feedback records.</p>

                <!-- Guest directory -->
                <div class="card adm-panel-card">
                    <h2>Guest Directory</h2>
                    <div id="guestDirectory" class="adm-table-wrap"></div>
                </div>

                <!-- Guest feedback -->
                <div class="card adm-panel-card">
                    <h2>Guest Feedback</h2>
                    <p class="sub">Sample demonstration feedback. The Guest page currently displays a thank-you message but does not save feedback in an array.</p>
                    <div class="adm-form-grid">
                        <div>
                            <label>Guest Name</label>
                            <input id="fbGuest">
                        </div>
                        <div>
                            <label>Feedback</label>
                            <input id="fbText">
                        </div>
                        <div>
                            <label>Status</label>
                            <select id="fbStatus">
                                <option>New</option>
                                <option>Reviewed</option>
                                <option>Resolved</option>
                            </select>
                        </div>
                    </div>
                    <p id="fbError" class="adm-error"></p>
                    <button type="button" onclick="addFeedback()">Add Feedback</button>
                    <div id="feedbackTable" class="adm-table-wrap"></div>
                </div>
            </section>

        </main>
    </div>

    <div class="footer">© 2026 The Grand Palace  Hotel Reservation &amp; Operation Management System</div>

</body>

</html>