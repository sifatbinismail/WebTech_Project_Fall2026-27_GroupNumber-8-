<?php
require_once __DIR__ . "/../Model/AuthModel.php";

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

function validateLoginEmail($email)
{
    if ($email == "") {
        return "Please enter your email.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return "Email format is not valid.";
    }
    return "";
}

function validateLoginPassword($password)
{
    if ($password == "") {
        return "Password is required.";
    }
    if (strlen($password) < 6) {
        return "Password must be at least 6 characters.";
    }
    return "";
}

$loginEmail = $loginEmailErr = $loginPassErr = $loginMessage = $loginMsgClass = "";
$rememberChecked = false;

$rolePortalMap = [
    "admin"        => "Admin.php",
    "manager"      => "Manager.php",
    "receptionist" => "Receptionist.php",
    "guest"        => "Guest.php"
];

$currentRole = isset($pageRole) ? strtolower($pageRole) : "manager";
$cookieKey = "hotel_" . $currentRole . "_email";

if (isset($_COOKIE[$cookieKey])) {
    $loginEmail = $_COOKIE[$cookieKey];
    $rememberChecked = true;
}

if (($_SERVER["REQUEST_METHOD"] ?? "") == "POST" && isset($_POST["loginSubmit"])) {
    $activeTab = "login";
    $loginEmail = trim($_POST["login_email"] ?? "");
    $loginPass = $_POST["login_password"] ?? "";
    $rememberChecked = isset($_POST["remember_me"]);

    $loginEmailErr = validateLoginEmail($loginEmail);
    $loginPassErr = validateLoginPassword($loginPass);

    if ($loginEmailErr == "" && $loginPassErr == "") {
        $auth = new AuthModel();
        $user = $auth->verifyLogin($loginEmail, $loginPass, $currentRole);

        if ($user) {
            session_regenerate_id(true);
            $_SESSION["logged_in"] = true;
            $_SESSION["user_id"] = $user["id"];
            $_SESSION["user_name"] = $user["first_name"] . " " . $user["last_name"];
            $_SESSION["user_email"] = $user["email"];
            $_SESSION["user_role"] = $user["role"];

            if ($rememberChecked) {
                setcookie($cookieKey, $loginEmail, time() + 86400 * 7, "/");
            } else {
                setcookie($cookieKey, "", time() - 86400 * 7, "/");
            }

            $portal = $rolePortalMap[$currentRole] ?? "../index.html";
            header("Location: " . $portal);
            exit();
        } else {
            $loginMessage = "Invalid email or password.";
            $loginMsgClass = "error";
        }
    }
}
?>