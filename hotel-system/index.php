<!DOCTYPE html>
<html lang="en-US">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>The Grand Palace</title>
    <link rel="stylesheet" href="Design/Index.css">
    <script src="JS/Index.js"></script>
</head>
<body>
<div class="home">
    <div class="hero">

        <div class="hero-text">
            <span class="tag">Hotel Reservation &amp; Operation Management System</span>
            <h1>Welcome To<br>The Grand Palace</h1>
            <p>Choose a user type to open its login page.</p>
        </div>
        <div class="user-grid">

            <div class="user-card admin">
                <h2>Admin</h2>
                <p>Manages staff accounts, room types and rates.</p>
                <button type="button" class="user-btn" onclick="window.location.href='Page/AdminLogin.php'">Admin Login →</button>
            </div>

            <div class="user-card manager">
                <h2>Manager</h2>
                <p>Manages rooms, housekeeping tasks and reports.</p>
                <button type="button" class="user-btn" onclick="window.location.href='Page/ManagerLogin.php'">Manager Login →</button>
            </div>

            <div class="user-card receptionist">
                <h2>Receptionist</h2>
                <p>Handles reservations, check-in, check-out and bills.</p>
                <button type="button" class="user-btn" onclick="window.location.href='Page/ReceptionistLogin.php'">Receptionist Login →</button>
            </div>

            <div class="user-card guest">
                <h2>Guest / Customer</h2>
                <p>Searches rooms, books, and gives feedback.</p>
                <button type="button" class="user-btn" onclick="window.location.href='Page/GuestLogin.php'">Guest Login →</button>
            </div>

        </div>
    </div>
</div>
<div class="footer">© <?php echo date("Y"); ?> The Grand Palace</div>
</body>
</html>