<?php
require_once '../includes/config.php';
header('Content-Type: application/json');

$course_id = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;

$query = mysqli_query($conn, "
    SELECT session_id, title, class_type, meeting_link, is_live 
    FROM class_sessions 
    WHERE course_id = $course_id AND class_type = 'live'
");

$sessions = [];
while ($row = mysqli_fetch_assoc($query)) {
    $sessions[] = $row;
}

echo json_encode($sessions);
?>