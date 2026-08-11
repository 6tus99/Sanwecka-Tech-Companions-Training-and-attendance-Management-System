<?php
require_once '../includes/config.php';
header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

$sender_id = $_SESSION['user_id'];
$type = isset($_POST['type']) ? $_POST['type'] : '';
$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$message = isset($_POST['message']) ? trim($_POST['message']) : '';

if (empty($message)) {
    echo json_encode(['success' => false, 'error' => 'Message cannot be empty']);
    exit;
}

if ($type == 'group') {
    // Check if user is member of this group
    $check_query = mysqli_query($conn, "
        SELECT 1 FROM message_group_members 
        WHERE group_id = $id AND user_id = $sender_id
    ");
    
    if (mysqli_num_rows($check_query) == 0) {
        echo json_encode(['success' => false, 'error' => 'You are not a member of this group']);
        exit;
    }
    
    $query = "INSERT INTO messages (group_id, sender_id, message, created_at) 
              VALUES ($id, $sender_id, '" . mysqli_real_escape_string($conn, $message) . "', NOW())";
    
    if (mysqli_query($conn, $query)) {
        echo json_encode(['success' => true, 'message_id' => mysqli_insert_id($conn)]);
    } else {
        echo json_encode(['success' => false, 'error' => mysqli_error($conn)]);
    }
    
} elseif ($type == 'direct') {
    $recipient_id = $id;
    
    $check_query = mysqli_query($conn, "SELECT user_id FROM users WHERE user_id = $recipient_id");
    if (mysqli_num_rows($check_query) == 0) {
        echo json_encode(['success' => false, 'error' => 'Recipient not found']);
        exit;
    }
    
    $query = "INSERT INTO messages (sender_id, recipient_id, message, created_at) 
              VALUES ($sender_id, $recipient_id, '" . mysqli_real_escape_string($conn, $message) . "', NOW())";
    
    if (mysqli_query($conn, $query)) {
        echo json_encode(['success' => true, 'message_id' => mysqli_insert_id($conn)]);
    } else {
        echo json_encode(['success' => false, 'error' => mysqli_error($conn)]);
    }
    
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid message type']);
}
?>