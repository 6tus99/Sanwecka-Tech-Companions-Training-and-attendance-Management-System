<?php
require_once '../includes/config.php';
session_start();
header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false]);
    exit;
}

$user_id = $_SESSION['user_id'];
$recipient_id = isset($_GET['recipient_id']) ? (int)$_GET['recipient_id'] : 0;
$group_id = isset($_GET['group_id']) ? (int)$_GET['group_id'] : 0;

if ($recipient_id > 0) {
    mysqli_query($conn, "UPDATE messages SET is_read = 1 
                         WHERE sender_id = $recipient_id AND recipient_id = $user_id");
} else if ($group_id > 0) {
    // Update group read status
    mysqli_query($conn, "INSERT INTO group_read_status (group_id, user_id, last_read) 
                         VALUES ($group_id, $user_id, NOW())
                         ON DUPLICATE KEY UPDATE last_read = NOW()");
}

echo json_encode(['success' => true]);
?>