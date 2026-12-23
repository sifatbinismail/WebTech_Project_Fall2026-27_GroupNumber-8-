<?php
require_once __DIR__ . "/../Controller/GuestController.php";
?>
<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <title>The Grand Palace - Guest Portal</title>
    <link rel="stylesheet" href="../Design/Guest.css">
    <script src="../JS/Guest.js"></script>
    <script src="../JS/GuestAjax.js"></script>
</head>

<body>

    <div class="header">
        <h2> The Grand Palace</h2>
        <span>Guest Portal</span>
        <div class="topright">
            <span><?php echo htmlspecialchars($_SESSION["user_name"] ?? "Guest"); ?></span>
            <a href="../Controller/LogoutController.php">Logout</a>
        </div>
    </div>

    <div class="container">

        <div class="sidebar">
            <h4>Guest Menu</h4>
            <button id="btn1" class="active" onclick="showSection('bookSection', 'btn1')">Book a Room</button>
            <button id="btn2" onclick="showSection('bookingsSection', 'btn2')">My Bookings</button>
            <button id="btn3" onclick="showSection('feedbackSection', 'btn3')">Feedback</button>
        </div>

        <div class="main">
            <h1>Guest Panel</h1>
            <p>Welcome to The Grand Palace. Book your favourite room.</p>

            <!-- Section 1: Book a Room -->
            <div id="bookSection">
                <div class="box">
                    <h3>Room Reservation</h3>

                    <form>
                        <label>Room Number</label>
                        <select id="RoomId">
                            <option value="">Select a room</option>
                            <?php while ($room = $rooms->fetch_assoc()) { ?>
                                <option value="<?php echo $room["id"]; ?>">
                                    <?php echo htmlspecialchars($room["room_number"] . " - " . $room["room_type"]); ?>
                                </option>
                            <?php } ?>
                        </select>

                        <label>Check-in Date</label>
                        <input type="date" id="CheckIn">

                        <label>Check-out Date</label>
                        <input type="date" id="CheckOut">

                        <br><br>
                        <button type="button" class="blue-btn" onclick="bookRoomAjax()">Confirm Booking</button>
                        <button type="reset" class="gray-btn">Reset</button>
                    </form>

                    <p id="bookMessage"></p>
                </div>
            </div>

            <!-- Section 2: My Bookings -->
            <div id="bookingsSection" style="display: none;">
                <div class="box">
                    <h3>My Bookings</h3>
                    <table>
                        <tr>
                            <th>Room</th>
                            <th>Type</th>
                            <th>Check-in</th>
                            <th>Check-out</th>
                        </tr>
                        <tbody id="bookingTableBody"></tbody>
                    </table>
                </div>
            </div>

            <!-- Section 3: Feedback -->
            <div id="feedbackSection" style="display: none;">
                <div class="box">
                    <h3>Feedback</h3>
                    <form>
                        <textarea id="FeedbackText" placeholder="Write your feedback here..."></textarea>
                        <br><br>
                        <button type="button" class="blue-btn" onclick="sendFeedbackAjax()">Submit</button>
                    </form>
                    <p id="feedbackMessage"></p>
                </div>
            </div>

        </div>
    </div>

    <script>loadBookingsAjax();</script>

</body>
</html>
