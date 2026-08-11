<?php
require_once '../includes/config.php';
session_start();
header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['chats' => []]);
    exit;
}

$user_id = $_SESSION['user_id'];

$query = "SELECT 
            DISTINCT 
            m.sender_id,
            m.recipient_id,
            u.user_id,
            u.full_name,
            u.role,
            (SELECT content FROM messages 
             WHERE (sender_id = $user_id AND recipient_id = u.user_id)
                OR (sender_id = u.user_id AND recipient_id = $user_id)
             ORDER BY created_at DESC LIMIT 1) as last_message,
            (SELECT COUNT(*) FROM messages 
             WHERE recipient_id = $user_id AND sender_id = u.user_id AND is_read = 0) as unread_count
          FROM messages m
          JOIN users u ON (u.user_id = m.sender_id OR u.user_id = m.recipient_id)
          WHERE (m.sender_id = $user_id OR m.recipient_id = $user_id)
            AND u.user_id != $user_id
          ORDER BY (SELECT MAX(created_at) FROM messages 
                    WHERE (sender_id = $user_id AND recipient_id = u.user_id)
                       OR (sender_id = u.user_id AND recipient_id = $user_id)) DESC";

$result = mysqli_query($conn, $query);
$chats = [];
while ($row = mysqli_fetch_assoc($result)) {
    $chats[] = $row;
}

echo json_encode(['chats' => $chats]);
?>