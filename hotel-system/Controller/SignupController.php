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

$suFirst = $suLast = $suEmail = $suBirthday = $suPhone = "";
$suFirstErr = $suLastErr = $suEmailErr = $suBirthdayErr = $suPhoneErr = $suPassErr = $suConfirmErr = "";
$signupResultMsg = $signupResultClass = "";
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["form_type"]) && $_POST["form_type"] == "signup") {
    $activeTab = "signup";
    $currentRole = isset($pageRole) ? strtolower($pageRole) : "manager";

    $suFirst = cleanInput($_POST["first_name"] ?? "");
    $suLast = cleanInput($_POST["last_name"] ?? "");
    $suEmail = cleanInput($_POST["email"] ?? "");
    $suBirthday = cleanInput($_POST["birthday"] ?? "");
    $suPhone = cleanInput($_POST["phone"] ?? "");
    $suPass = $_POST["password"] ?? "";
    $suConfirm = $_POST["confirm_password"] ?? "";

    // 1. First name
    if ($suFirst == "") {
        $suFirstErr = "First name is required.";
    } elseif (!preg_match("/^[a-zA-Z ]+$/", $suFirst)) {
        $suFirstErr = "Only letters and spaces are allowed.";
    }

    // 2. Last name
    if ($suLast == "") {
        $suLastErr = "Last name is required.";
    } elseif (!preg_match("/^[a-zA-Z ]+$/", $suLast)) {
        $suLastErr = "Only letters and spaces are allowed.";
    }

    // 3. Email
    $auth = new AuthModel();
    if ($suEmail == "") {
        $suEmailErr = "Email is required.";
    } elseif (!filter_var($suEmail, FILTER_VALIDATE_EMAIL)) {
        $suEmailErr = "Invalid email format.";
    } elseif ($auth->isEmailRegistered($suEmail)) {
        $suEmailErr = "This email is already registered.";
    }

    // 4. Birthday (must be 18+)
    if ($suBirthday == "") {
        $suBirthdayErr = "Birthday is required.";
    } else {
        $dob = DateTime::createFromFormat("Y-m-d", $suBirthday);
        $today = new DateTime();
        if (!$dob || $dob->format("Y-m-d") !== $suBirthday) {
            $suBirthdayErr = "Enter a valid date.";
        } else {
            $age = $today->diff($dob)->y;
            if ($dob > $today || $age < 18) {
                $suBirthdayErr = "You must be at least 18 years old.";
            }
        }
    }

    // 5. BD Phone number
    if ($suPhone == "") {
        $suPhoneErr = "Phone number is required.";
    } elseif (!preg_match("/^(\+88)?01[3-9][0-9]{8}$/", $suPhone)) {
        $suPhoneErr = "Enter a valid BD number (e.g. 01712345678).";
    }

    // 6. Password (8+ chars, upper, lower, number, special char)
    if ($suPass == "") {
        $suPassErr = "Password is required.";
    } elseif (strlen($suPass) < 8) {
        $suPassErr = "Password must be at least 8 characters.";
    } elseif (!preg_match("/[A-Z]/", $suPass) || !preg_match("/[a-z]/", $suPass) || !preg_match("/[0-9]/", $suPass) || !preg_match("/[@#$%]/", $suPass)) {
        $suPassErr = "Use uppercase, lowercase, a number, and one of @ # $ %.";
    }

    // 7. Retype password
    if ($suConfirm == "") {
        $suConfirmErr = "Please retype your password.";
    } elseif ($suPass !== $suConfirm) {
        $suConfirmErr = "Passwords do not match.";
    }

    $hasError = ($suFirstErr != "" || $suLastErr != "" || $suEmailErr != "" ||
                 $suBirthdayErr != "" || $suPhoneErr != "" || $suPassErr != "" || $suConfirmErr != "");

    if (!$hasError) {
        if ($auth->registerAccount($suFirst, $suLast, $suEmail, $suBirthday, $suPhone, $suPass, $currentRole)) {
            // Switch to Login tab and pre-fill email
            $activeTab = "login";
            $loginEmail = $suEmail;
            $loginResultMsg = "Account created successfully! Please log in.";
            $loginResultClass = "ok";

            $suFirst = $suLast = $suEmail = $suBirthday = $suPhone = "";
        } else {
            $signupResultMsg = "Could not create account. Try again.";
            $signupResultClass = "error";
        }
    }
}
?>