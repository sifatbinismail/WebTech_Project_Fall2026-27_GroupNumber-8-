<?php
require_once __DIR__ . "/../Model/db.php";

$db = new DBConnection();
$conn = $db->openConnection();

$accounts = [
    ["System", "Admin", "admin@hotel.com", "1995-01-10", "01700000001", "admin123", "admin"],
    ["Hotel", "Manager", "manager@hotel.com", "1994-05-12", "01700000002", "manager123", "manager"],
    ["Front", "Desk", "reception@hotel.com", "1998-03-20", "01700000003", "recep123", "receptionist"],
    ["Demo", "Guest", "guest@hotel.com", "2000-08-15", "01700000004", "guest123", "guest"]
];

$sql = "INSERT IGNORE INTO users (first_name, last_name, email, birthday, phone, password, role)
        VALUES (?, ?, ?, ?, ?, ?, ?)";
$stmt = $conn->prepare($sql);

foreach ($accounts as $acc) {
    $hashedPass = password_hash($acc[5], PASSWORD_DEFAULT);
    $stmt->bind_param("sssssss", $acc[0], $acc[1], $acc[2], $acc[3], $acc[4], $hashedPass, $acc[6]);
    $stmt->execute();
}

$stmt->close();
$conn->close();

echo "All 4 test accounts added to hotel_system_db successfully.";
?>