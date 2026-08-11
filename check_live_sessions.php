<?php
require_once '../includes/config.php';
session_start();
header('Content-Type: application/json');

if (!isLoggedIn() || !hasRole('trainee')) {
    echo json_encode(['has_live' => false]);
    exit;
}

$course_id = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;
$trainee_id = $_SESSION['user_id'];
$last_check = isset($_GET['last_check']) ? (int)$_GET['last_check'] : 0;

// Convert timestamp to datetime
$last_check_datetime = date('Y-m-d H:i:s', $last_check / 1000);

// Check for new live sessions in this course that are currently active
$query = mysqli_query($conn, "
    SELECT cs.session_id, cs.title, cs.meeting_link, cs.description, cs.created_at
    FROM class_sessions cs
    WHERE cs.course_id = $course_id 
    AND cs.class_type = 'live'
    AND cs.is_live = 1
    AND cs.created_at > '$last_check_datetime'
    ORDER BY cs.created_at DESC
    LIMIT 1
");

if (mysqli_num_rows($query) > 0) {
    $session = mysqli_fetch_assoc($query);
    
    echo json_encode([
        'has_live' => true,
        'session' => $session,
        'current_time' => time() * 1000
    ]);
} else {
    // Also check for any live session that started more recently
    $alt_query = mysqli_query($conn, "
        SELECT cs.session_id, cs.title, cs.meeting_link, cs.description, cs.created_at
        FROM class_sessions cs
        WHERE cs.course_id = $course_id 
        AND cs.class_type = 'live'
        AND cs.is_live = 1
        ORDER BY cs.created_at DESC
        LIMIT 1
    ");
    
    if (mysqli_num_rows($alt_query) > 0) {
        $session = mysqli_fetch_assoc($alt_query);
        echo json_encode([
            'has_live' => true,
            'session' => $session,
            'current_time' => time() * 1000
        ]);
    } else {
        echo json_encode([
            'has_live' => false,
            'current_time' => time() * 1000
        ]);
    }
}
?>