<?php
require_once '../includes/config.php';
header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false]);
    exit;
}

$recipient_id = (int)$_POST['recipient_id'];
$title = mysqli_real_escape_string($conn, $_POST['title']);
$message = mysqli_real_escape_string($conn, $_POST['message']);
$type = mysqli_real_escape_string($conn, $_POST['type']);
$sender_id = $_SESSION['user_id'];

$query = "INSERT INTO notifications (sender_id, recipient_id, recipient_role, title, message, type) 
          VALUES ($sender_id, $recipient_id, 'trainee', '$title', '$message', '$type')";

echo json_encode(['success' => mysqli_query($conn, $query)]);
?>