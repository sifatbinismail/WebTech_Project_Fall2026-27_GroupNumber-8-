<?php
require_once __DIR__ . "/../Model/AuthModel.php";

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

function validatePersonName($name, $label)
{
    if ($name == "") {
        return "Please enter your " . $label . ".";
    }
    if (!preg_match("/^[a-zA-Z ]{2,50}$/", $name)) {
        return ucfirst($label) . " can only contain letters and spaces.";
    }
    return "";
}

function validateSignupEmail($email)
{
    if ($email == "") {
        return "Please enter your email.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return "Email format is not valid.";
    }
    return "";
}

function validateBirthday($birthday)
{
    if ($birthday == "") {
        return "Please select your birthday.";
    }
    if (strtotime($birthday) > strtotime("-18 years")) {
        return "You must be at least 18 years old.";
    }
    return "";
}

function validatePhone($phone)
{
    if ($phone == "") {
        return "Please enter your phone number.";
    }
    if (!preg_match("/^01[3-9][0-9]{8}$/", $phone)) {
        return "Enter a valid Bangladeshi number (e.g. 01712345678).";
    }
    return "";
}

function validateSignupPassword($password)
{
    if ($password == "") {
        return "Please enter a password.";
    }
    if (strlen($password) < 8) {
        return "Password must be at least 8 characters.";
    }
    if (!preg_match("/[A-Z]/", $password) || !preg_match("/[a-z]/", $password) || !preg_match("/[0-9]/", $password) || !preg_match("/[@#$%]/", $password)) {
        return "Use uppercase, lowercase, a number, and one of @ # $ %.";
    }
    return "";
}

function validateConfirmPassword($password, $confirm)
{
    if ($confirm == "") {
        return "Please retype your password.";
    }
    if ($password !== $confirm) {
        return "Passwords do not match.";
    }
    return "";
}

$suFirst = $suLast = $suEmail = $suBirthday = $suPhone = "";
$suFirstErr = $suLastErr = $suEmailErr = $suBirthdayErr = $suPhoneErr = $suPassErr = $suConfirmErr = "";
$signupMessage = $signupMsgClass = "";

// Built-in AJAX live email check
if (isset($_POST["checkEmail"])) {
    $email = trim($_POST["email"] ?? "");
    $emailError = validateSignupEmail($email);

    if ($emailError == "") {
        $auth = new AuthModel();
        if ($auth->isEmailRegistered($email)) {
            $emailError = "Email already exists.";
        }
    }

    echo ($emailError == "") ? "<span style='color:green'>Email Available</span>" : $emailError;
    exit();
}

if (($_SERVER["REQUEST_METHOD"] ?? "") == "POST" && isset($_POST["signupSubmit"])) {
    $activeTab = "signup";
    $currentRole = isset($pageRole) ? strtolower($pageRole) : "manager";

    $suFirst = trim($_POST["first_name"] ?? "");
    $suLast = trim($_POST["last_name"] ?? "");
    $suEmail = trim($_POST["email"] ?? "");
    $suBirthday = trim($_POST["birthday"] ?? "");
    $suPhone = trim($_POST["phone"] ?? "");
    $suPass = $_POST["password"] ?? "";
    $suConfirm = $_POST["confirm_password"] ?? "";

    $suFirstErr = validatePersonName($suFirst, "first name");
    $suLastErr = validatePersonName($suLast, "last name");
    $suEmailErr = validateSignupEmail($suEmail);
    $suBirthdayErr = validateBirthday($suBirthday);
    $suPhoneErr = validatePhone($suPhone);
    $suPassErr = validateSignupPassword($suPass);
    $suConfirmErr = validateConfirmPassword($suPass, $suConfirm);

    if (
        $suFirstErr == "" && $suLastErr == "" && $suEmailErr == "" &&
        $suBirthdayErr == "" && $suPhoneErr == "" && $suPassErr == "" && $suConfirmErr == ""
    ) {
        $auth = new AuthModel();
        if ($auth->isEmailRegistered($suEmail)) {
            $suEmailErr = "This email is already registered.";
        } elseif ($auth->registerAccount($suFirst, $suLast, $suEmail, $suBirthday, $suPhone, $suPass, $currentRole)) {
            $activeTab = "login";
            $loginEmail = $suEmail;
            $loginMessage = "Account created successfully! Please log in.";
            $loginMsgClass = "ok";
            $suFirst = $suLast = $suEmail = $suBirthday = $suPhone = "";
        } else {
            $signupMessage = "Registration failed, try again.";
            $signupMsgClass = "error";
        }
    }
}
?>