<?php
require_once '../includes/config.php';
session_start();
header('Content-Type: application/json');

$user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;

if ($user_id > 0) {
    $result = mysqli_query($conn, "SELECT user_id, full_name, role FROM users WHERE user_id = $user_id");
    if ($row = mysqli_fetch_assoc($result)) {
        echo json_encode($row);
    } else {
        echo json_encode(['user_id' => 0, 'full_name' => 'Unknown']);
    }
} else {
    echo json_encode(['user_id' => 0, 'full_name' => 'Unknown']);
}
?>