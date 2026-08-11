<?php
require_once '../includes/config.php';
session_start();
header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['groups' => []]);
    exit;
}

$user_id = $_SESSION['user_id'];

$query = "SELECT 
            mg.group_id, 
            mg.group_name,
            (SELECT COUNT(*) FROM group_members WHERE group_id = mg.group_id) as member_count,
            (SELECT content FROM messages WHERE group_id = mg.group_id ORDER BY created_at DESC LIMIT 1) as last_message,
            (SELECT COUNT(*) FROM messages m 
             WHERE m.group_id = mg.group_id 
             AND m.created_at > COALESCE(
                 (SELECT last_read FROM group_read_status 
                  WHERE group_id = mg.group_id AND user_id = $user_id), 
                 '1970-01-01'
             )) as unread_count
          FROM message_groups mg
          JOIN group_members gm ON mg.group_id = gm.group_id
          WHERE gm.user_id = $user_id
          ORDER BY (SELECT MAX(created_at) FROM messages WHERE group_id = mg.group_id) DESC";

$result = mysqli_query($conn, $query);
$groups = [];
while ($row = mysqli_fetch_assoc($result)) {
    $groups[] = $row;
}

echo json_encode(['groups' => $groups]);
?>