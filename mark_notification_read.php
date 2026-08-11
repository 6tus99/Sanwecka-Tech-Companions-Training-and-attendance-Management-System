<?php
require_once '../includes/config.php';
session_start();
header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false]);
    exit;
}

$notification_id = (int)$_POST['notification_id'];
$user_id = $_SESSION['user_id'];

mysqli_query($conn, "UPDATE notifications SET is_read = 1 WHERE notification_id = $notification_id AND recipient_id = $user_id");

echo json_encode(['success' => true]);
?>