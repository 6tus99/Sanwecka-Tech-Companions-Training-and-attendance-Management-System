<?php
require_once '../includes/config.php';
session_start();
header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['users' => []]);
    exit;
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Get users that the current user can message
$query = "SELECT user_id, full_name, role FROM users WHERE user_id != $user_id";
$result = mysqli_query($conn, $query);
$users = [];
while ($row = mysqli_fetch_assoc($result)) {
    $users[] = $row;
}

echo json_encode(['users' => $users]);
?>