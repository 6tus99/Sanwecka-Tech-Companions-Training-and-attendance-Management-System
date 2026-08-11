<?php
require_once '../includes/config.php';
header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

$user_id = $_SESSION['user_id'];
$sender_id = isset($_POST['sender_id']) ? (int)$_POST['sender_id'] : 0;

if ($sender_id > 0) {
    // Mark messages from specific sender as read
    mysqli_query($conn, "
        UPDATE messages 
        SET is_read = 1 
        WHERE sender_id = $sender_id AND recipient_id = $user_id AND group_id IS NULL
    ");
    echo json_encode(['success' => true]);
} else {
    // Mark all messages as read
    mysqli_query($conn, "
        UPDATE messages 
        SET is_read = 1 
        WHERE (recipient_id = $user_id OR 
               group_id IN (SELECT group_id FROM message_group_members WHERE user_id = $user_id))
        AND sender_id != $user_id
    ");
    echo json_encode(['success' => true]);
}
?>
