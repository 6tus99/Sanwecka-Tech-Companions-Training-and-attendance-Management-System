<?php
require_once '../includes/config.php';
header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['error' => 'Not logged in', 'unread_count' => 0, 'new_messages' => []]);
    exit;
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];
$last_check = isset($_GET['last_check']) ? (int)$_GET['last_check'] : 0;

if ($user_role == 'trainee') {
    // For trainees: messages from trainers or group messages
    // Get unread count
    $unread_query = mysqli_query($conn, "
        SELECT COUNT(*) as unread FROM messages 
        WHERE ((recipient_id = $user_id AND group_id IS NULL) 
               OR (group_id IN (SELECT group_id FROM message_group_members WHERE user_id = $user_id)))
        AND is_read = 0 AND sender_id != $user_id
    ");
    $unread_data = mysqli_fetch_assoc($unread_query);
    $unread_count = (int)($unread_data['unread'] ?? 0);
    
    // Get new messages since last check
    $new_messages = [];
    if ($last_check > 0) {
        $new_query = mysqli_query($conn, "
            SELECT m.*, u.full_name as sender_name
            FROM messages m
            JOIN users u ON m.sender_id = u.user_id
            WHERE ((m.recipient_id = $user_id AND m.group_id IS NULL) 
                   OR (m.group_id IN (SELECT group_id FROM message_group_members WHERE user_id = $user_id)))
            AND m.sender_id != $user_id
            AND UNIX_TIMESTAMP(m.created_at) > $last_check
            ORDER BY m.created_at DESC
            LIMIT 10
        ");
        while ($row = mysqli_fetch_assoc($new_query)) {
            $new_messages[] = $row;
        }
    }
    
    echo json_encode([
        'success' => true,
        'unread_count' => $unread_count,
        'new_count' => count($new_messages),
        'new_messages' => $new_messages
    ]);
    
} elseif ($user_role == 'trainer') {
    // For trainers: messages from trainees
    $unread_query = mysqli_query($conn, "
        SELECT COUNT(*) as unread FROM messages 
        WHERE (recipient_id = $user_id OR 
               group_id IN (SELECT group_id FROM message_group_members WHERE user_id = $user_id))
        AND is_read = 0 AND sender_id != $user_id
    ");
    $unread_data = mysqli_fetch_assoc($unread_query);
    $unread_count = (int)($unread_data['unread'] ?? 0);
    
    $new_messages = [];
    if ($last_check > 0) {
        $new_query = mysqli_query($conn, "
            SELECT m.*, u.full_name as sender_name
            FROM messages m
            JOIN users u ON m.sender_id = u.user_id
            WHERE (m.recipient_id = $user_id OR 
                   m.group_id IN (SELECT group_id FROM message_group_members WHERE user_id = $user_id))
            AND m.sender_id != $user_id
            AND UNIX_TIMESTAMP(m.created_at) > $last_check
            ORDER BY m.created_at DESC
            LIMIT 10
        ");
        while ($row = mysqli_fetch_assoc($new_query)) {
            $new_messages[] = $row;
        }
    }
    
    echo json_encode([
        'success' => true,
        'unread_count' => $unread_count,
        'new_count' => count($new_messages),
        'new_messages' => $new_messages
    ]);
} else {
    echo json_encode(['error' => 'Invalid role', 'unread_count' => 0, 'new_messages' => []]);
}
?>