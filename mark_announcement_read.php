<?php
require_once '../includes/config.php';
header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

$user_id = $_SESSION['user_id'];
$announcement_id = isset($_POST['announcement_id']) ? (int)$_POST['announcement_id'] : 0;

if ($announcement_id > 0) {
    $check = mysqli_query($conn, "SELECT 1 FROM announcement_reads WHERE announcement_id = $announcement_id AND user_id = $user_id");
    if (mysqli_num_rows($check) == 0) {
        mysqli_query($conn, "INSERT INTO announcement_reads (announcement_id, user_id) VALUES ($announcement_id, $user_id)");
    }
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid announcement ID']);
}
?>