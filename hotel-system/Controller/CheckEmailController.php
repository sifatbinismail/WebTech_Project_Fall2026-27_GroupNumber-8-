<?php
require_once __DIR__ . "/../Model/AuthModel.php";

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["email"])) {
    $email = trim($_POST["email"]);

    if ($email == "") {
        echo "";
        exit();
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo "INVALID";
        exit();
    }

    $auth = new AuthModel();
    if ($auth->isEmailRegistered($email)) {
        echo "TAKEN";
    } else {
        echo "AVAILABLE";
    }
}
?>