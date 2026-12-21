<?php
session_start();
$role = $_SESSION["user_role"] ?? "";

$_SESSION = [];
session_destroy();

$loginPages = [
    "admin"        => "../Page/AdminLogin.php",
    "manager"      => "../Page/ManagerLogin.php",
    "receptionist" => "../Page/ReceptionistLogin.php",
    "guest"        => "../Page/GuestLogin.php"
];

$goTo = $loginPages[$role] ?? "../index.html";
header("Location: " . $goTo);
exit();
?>