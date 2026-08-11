<?php
require_once '../includes/config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['live_classes' => []]);
    exit;
}

$user_id = $_SESSION['user_id'];
$today = date('Y-m-d');

// Get trainee's enrolled course
$course = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT r.course_id 
    FROM registrations r
    WHERE r.trainee_id = $user_id AND r.status = 'approved'
    LIMIT 1
"));

if (!$course) {
    echo json_encode(['live_classes' => []]);
    exit;
}

$course_id = $course['course_id'];

// Get live classes for today
$query = mysqli_query($conn, "
    SELECT cs.id, cs.title, cs.meeting_link
    FROM class_sessions cs
    WHERE cs.course_id = $course_id 
    AND cs.session_date = '$today'
    AND cs.class_type = 'virtual'
    AND cs.meeting_link IS NOT NULL
");

$live_classes = [];
while ($row = mysqli_fetch_assoc($query)) {
    $live_classes[] = $row;
}

echo json_encode(['live_classes' => $live_classes]);
?>