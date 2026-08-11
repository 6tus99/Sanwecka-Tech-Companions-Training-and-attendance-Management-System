<?php
require_once '../includes/config.php';

if (!isLoggedIn() || !hasRole('trainer')) {
    redirect('../login.php');
}

$trainer_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['schedule_live'])) {
    $course_id = (int)$_POST['course_id'];
    $session_date = mysqli_real_escape_string($conn, $_POST['session_date']);
    $start_time = mysqli_real_escape_string($conn, $_POST['start_time']);
    $end_time = mysqli_real_escape_string($conn, $_POST['end_time']);
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $description = mysqli_real_escape_string($conn, $_POST['description'] ?? '');
    
    // Generate a unique Jitsi room name
    $jitsi_room = 'sanwecka_' . $course_id . '_' . date('Ymd') . '_' . uniqid();
    
    // Insert into class_sessions
    $insert_sql = "INSERT INTO class_sessions (course_id, trainer_id, title, session_date, start_time, end_time, class_type, meeting_link, description, is_live) 
                   VALUES ($course_id, $trainer_id, '$title', '$session_date', '$start_time', '$end_time', 'live', '$jitsi_room', '$description', 1)";
    
    if (mysqli_query($conn, $insert_sql)) {
        $_SESSION['success'] = "Live class scheduled successfully!";
        header("Location: class.php?id=$course_id&month=" . date('n', strtotime($session_date)) . "&year=" . date('Y', strtotime($session_date)));
        exit();
    } else {
        $_SESSION['error'] = "Error: " . mysqli_error($conn);
        header("Location: class.php?id=$course_id");
        exit();
    }
}
?>