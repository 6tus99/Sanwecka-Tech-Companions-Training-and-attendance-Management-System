<?php
require_once '../includes/config.php';
header('Content-Type: application/json');

if (!isLoggedIn() || !hasRole('trainer')) {
    echo json_encode(['success' => false]);
    exit;
}

$session_id = isset($_GET['session_id']) ? (int)$_GET['session_id'] : 0;

$query = mysqli_query($conn, "
    SELECT cs.*, ls.room_code 
    FROM class_sessions cs
    LEFT JOIN live_sessions ls ON cs.session_id = ls.class_session_id
    WHERE cs.session_id = $session_id AND cs.trainer_id = {$_SESSION['user_id']}
");

if ($row = mysqli_fetch_assoc($query)) {
    echo json_encode(['success' => true, 'session' => $row]);
} else {
    echo json_encode(['success' => false]);
}
?>