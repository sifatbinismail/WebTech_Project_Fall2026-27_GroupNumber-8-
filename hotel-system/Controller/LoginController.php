<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . "/../Model/AuthModel.php";

if (!function_exists("cleanInput")) {
    function cleanInput($val) {
        $val = trim($val);
        $val = stripslashes($val);
        return $val;
    }
}

$loginEmail = "";
$loginEmailErr = "";
$loginPassErr = "";
$loginResultMsg = "";
$loginResultClass = "";
$rememberChecked = false;

$rolePortalMap = [
    "admin"        => "Admin.php",
    "manager"      => "Manager.php",
    "receptionist" => "Receptionist.php",
    "guest"        => "Guest.php"
];

$currentRole = isset($pageRole) ? strtolower($pageRole) : "manager";
$cookieKey = "saved_email_" . $currentRole;

// Load saved email from cookie if user previously checked Remember Me
if (isset($_COOKIE[$cookieKey])) {
    $loginEmail = $_COOKIE[$cookieKey];
    $rememberChecked = true;
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["form_type"]) && $_POST["form_type"] == "login") {
    $activeTab = "login";
    $loginEmail = cleanInput($_POST["login_email"] ?? "");
    $loginPass = $_POST["login_password"] ?? "";
    $rememberChecked = isset($_POST["remember_me"]);

    // Validate email
    if ($loginEmail == "") {
        $loginEmailErr = "Email is required.";
    } elseif (!filter_var($loginEmail, FILTER_VALIDATE_EMAIL)) {
        $loginEmailErr = "Enter a valid email address.";
    }

    // Validate password
    if ($loginPass == "") {
        $loginPassErr = "Password is required.";
    } elseif (strlen($loginPass) < 6) {
        $loginPassErr = "Password must be at least 6 characters.";
    }

    if ($loginEmailErr == "" && $loginPassErr == "") {
        $auth = new AuthModel();
        $account = $auth->verifyLogin($loginEmail, $loginPass, $currentRole);

        if ($account) {
            session_regenerate_id(true);
            $_SESSION["logged_in"] = true;
            $_SESSION["user_id"] = $account["id"];
            $_SESSION["user_name"] = $account["first_name"] . " " . $account["last_name"];
            $_SESSION["user_email"] = $account["email"];
            $_SESSION["user_role"] = $account["role"];

            if ($rememberChecked) {
                setcookie($cookieKey, $loginEmail, time() + (86400 * 7), "/");
            } else {
                setcookie($cookieKey, "", time() - 3600, "/");
            }

            $portal = $rolePortalMap[$currentRole] ?? "../index.html";
            header("Location: " . $portal);
            exit();
        } else {
            $loginResultMsg = "Invalid email or password for this portal.";
            $loginResultClass = "error";
        }
    }
}
?>