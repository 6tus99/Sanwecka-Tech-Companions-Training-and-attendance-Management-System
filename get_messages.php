<?php
require_once '../includes/config.php';
header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'Not logged in', 'messages' => []]);
    exit;
}

$user_id = $_SESSION['user_id'];
$type = isset($_GET['type']) ? $_GET['type'] : '';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$messages = [];

if ($type == 'group' && $id > 0) {
    $query = mysqli_query($conn, "
        SELECT m.*, u.full_name as sender_name
        FROM messages m
        JOIN users u ON m.sender_id = u.user_id
        WHERE m.group_id = $id
        ORDER BY m.created_at ASC
    ");
    
    while ($row = mysqli_fetch_assoc($query)) {
        $messages[] = $row;
    }
    
    mysqli_query($conn, "UPDATE messages SET is_read = 1 WHERE group_id = $id AND sender_id != $user_id");
    
} elseif ($type == 'direct' && $id > 0) {
    $query = mysqli_query($conn, "
        SELECT m.*, u.full_name as sender_name
        FROM messages m
        JOIN users u ON m.sender_id = u.user_id
        WHERE ((m.sender_id = $user_id AND m.recipient_id = $id) 
               OR (m.sender_id = $id AND m.recipient_id = $user_id))
        AND m.group_id IS NULL
        ORDER BY m.created_at ASC
    ");
    
    while ($row = mysqli_fetch_assoc($query)) {
        $messages[] = $row;
    }
    
    mysqli_query($conn, "UPDATE messages SET is_read = 1 WHERE sender_id = $id AND recipient_id = $user_id");
}

echo json_encode(['success' => true, 'messages' => $messages]);
?>