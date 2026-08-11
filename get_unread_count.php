<?php
require_once '../includes/config.php';
session_start();
header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['unread_count' => 0]);
    exit;
}

$user_id = $_SESSION['user_id'];

// Count unread direct messages
$direct_query = "SELECT COUNT(*) as count FROM messages 
                 WHERE recipient_id = $user_id AND is_read = 0";
$direct_result = mysqli_query($conn, $direct_query);
$direct_count = (int)(mysqli_fetch_assoc($direct_result)['count'] ?? 0);

// Count unread group messages
$group_query = "SELECT COUNT(*) as count 
                FROM messages m
                JOIN group_members gm ON m.group_id = gm.group_id
                WHERE gm.user_id = $user_id 
                AND m.created_at > COALESCE(
                    (SELECT last_read FROM group_read_status 
                     WHERE group_id = m.group_id AND user_id = $user_id), 
                    '1970-01-01'
                )";
$group_result = mysqli_query($conn, $group_query);
$group_count = (int)(mysqli_fetch_assoc($group_result)['count'] ?? 0);

echo json_encode(['unread_count' => $direct_count + $group_count]);
?>