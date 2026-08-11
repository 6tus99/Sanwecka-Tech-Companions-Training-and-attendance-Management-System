<?php
require_once '../includes/config.php';
session_start();
header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['notifications' => []]);
    exit;
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

$query = mysqli_query($conn, "
    SELECT n.*, u.full_name as sender_name
    FROM notifications n
    JOIN users u ON n.sender_id = u.user_id
    WHERE n.recipient_id = $user_id AND n.recipient_role = '$role'
    ORDER BY n.created_at DESC
    LIMIT 20
");

$notifications = [];
while ($row = mysqli_fetch_assoc($query)) {
    $notifications[] = $row;
}

echo json_encode(['notifications' => $notifications]);
?>